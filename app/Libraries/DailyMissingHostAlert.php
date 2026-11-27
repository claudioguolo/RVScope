<?php

namespace App\Libraries;

use App\Models\AppSettingModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class DailyMissingHostAlert
{
    public function __construct(
        private BaseConnection $db,
        private AppSettingModel $settings,
        private SmtpMailer $mailer,
    ) {
    }

    /** Read-only inspection of the latest snapshot, even when no VM is eligible. */
    public function pending(): array
    {
        $date = $this->db->query('SELECT MAX(reference_date) AS reference_date FROM rvtools_vm_inventory')
            ->getRowArray()['reference_date'] ?? null;
        if ($date === null) {
            return ['date' => null, 'rows' => []];
        }
        $rows = $this->db->query(
            "SELECT inv.vm, inv.os_name,
                    CASE WHEN mu.is_deleted = FALSE
                         THEN NULLIF(NULLIF(TRIM(mu.name), ''), 'Sem registro') END AS management_unit,
                    NULLIF(NULLIF(TRIM(tr.name), ''), 'Sem registro') AS technical_responsible
             FROM rvtools_vm_inventory inv
             LEFT JOIN hosts_info info ON info.vm = inv.vm
             LEFT JOIN management_units mu ON mu.id = info.management_unit_id
             LEFT JOIN technical_responsibles tr ON tr.id = info.technical_responsible_id
             WHERE inv.reference_date = ?
               AND inv.power_state = 'poweredOn'
               AND inv.included_in_reports = TRUE
               AND (mu.id IS NULL OR mu.is_deleted = TRUE
                    OR TRIM(COALESCE(mu.name, '')) IN ('', 'Sem registro')
                    OR tr.id IS NULL OR TRIM(COALESCE(tr.name, '')) IN ('', 'Sem registro'))
             ORDER BY LOWER(inv.vm), inv.vm",
            [$date],
        )->getResultArray();
        return ['date' => $date, 'rows' => $rows];
    }

    /** Explicit administrative test: reads inventory, never consumes the daily run. */
    public function sendTest(string $searchUrl): void
    {
        $configuration = $this->settings->missingHostAlertConfiguration();
        $recipient = (string) ($configuration['recipient'] ?? '');
        if (strlen($recipient) > 254 || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Salve um e-mail de administrador válido antes de enviar o relatório de teste.');
        }
        try {
            $pending = $this->pending();
        } catch (\Throwable $exception) {
            throw new ReportTestException('database', $exception);
        }
        try {
            $message = (new MissingHostAlertMessage())->render(
                $pending['date'] ?? 'Nenhuma coleta importada', $pending['rows'], $searchUrl, true,
            );
        } catch (\Throwable $exception) {
            throw new ReportTestException('message', $exception);
        }
        try {
            $this->mailer->send($recipient, '[TESTE] [RVScope] Relatório de VMs sem gerência ou responsável técnico', $message);
        } catch (\Throwable $exception) {
            throw new ReportTestException('smtp', $exception);
        }
    }

    public function run(?DateTimeImmutable $now = null): string
    {
        $now ??= new DateTimeImmutable('now', new DateTimeZone(DailyHostAlertSchedule::TIMEZONE));
        $configuration = $this->settings->missingHostAlertConfiguration();
        $schedule = new DailyHostAlertSchedule();
        if (! $schedule->due($configuration, null, $now)) {
            return 'skipped';
        }
        // Session-scoped PostgreSQL lock covers delivery across concurrent containers.
        $lock = $this->db->query('SELECT pg_try_advisory_lock(762819403) AS acquired')->getRowArray();
        if (! in_array($lock['acquired'] ?? false, [true, 't', 'true', 1, '1'], true)) {
            return 'skipped';
        }
        try {
            $day = $now->setTimezone(new DateTimeZone(DailyHostAlertSchedule::TIMEZONE))->format('Y-m-d');
            $run = $this->db->table('daily_host_alert_runs')->where('notification_date', $day)->get()->getRowArray();
            if (! $schedule->due($configuration, $run, $now)) {
                return 'skipped';
            }
            $pending = $this->pending();
            // No imported snapshot yet: wait for the first import instead of consuming the day.
            if ($pending['date'] === null) {
                return 'skipped';
            }
            $timestamp = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $status = $pending['rows'] === [] ? 'empty' : 'running';
            $result = $this->db->query(
                'INSERT INTO daily_host_alert_runs (notification_date, reference_date, status, attempted_at, vm_count)
                 VALUES (?, ?, ?, ?, ?)
                 ON CONFLICT (notification_date) DO UPDATE SET
                 reference_date = EXCLUDED.reference_date, status = EXCLUDED.status,
                 attempted_at = EXCLUDED.attempted_at, vm_count = EXCLUDED.vm_count',
                [$day, $pending['date'], $status, $timestamp, count($pending['rows'])],
            );
            if ($result === false) {
                throw new RuntimeException('Falha ao registrar a execução do alerta diário.');
            }
            if ($status === 'empty') {
                return 'empty';
            }
            try {
                helper('url');
                $message = (new MissingHostAlertMessage())->render($pending['date'], $pending['rows'], site_url('reports/buscar'));
                $this->mailer->send($configuration['recipient'], '[RVScope] VMs sem gerência ou responsável técnico — ' . $day, $message);
            } catch (\Throwable $exception) {
                $this->db->table('daily_host_alert_runs')->where('notification_date', $day)->update(['status' => 'failed']);
                throw new RuntimeException('Falha no envio do alerta diário. Verifique o SMTP na administração.');
            }
            // Keep "running" if recording success fails: avoid blind duplicate delivery.
            if (! $this->db->table('daily_host_alert_runs')->where('notification_date', $day)->update([
                'status' => 'sent',
                'sent_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
            ])) {
                throw new RuntimeException('E-mail enviado, mas não foi possível registrar a confirmação.');
            }
            return 'sent';
        } finally {
            $this->db->query('SELECT pg_advisory_unlock(762819403)');
        }
    }
}
