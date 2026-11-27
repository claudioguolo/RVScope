<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class BatchHostMigration
{
    public const MAX_HOSTS = 500;

    public function __construct(private BaseConnection $db)
    {
    }

    public function hosts(int $managementId, ?int $responsibleId): array
    {
        $date = $this->db->query('SELECT MAX(reference_date) AS reference_date FROM rvtools_vm_inventory')
            ->getRowArray()['reference_date'] ?? null;
        $hosts = $date === null || $managementId < 0 ? [] : $this->eligible($date, $managementId, $responsibleId);
        return ['date' => $date, 'hosts' => $hosts];
    }

    private function eligible(string $date, int $managementId, ?int $responsibleId, ?array $vms = null): array
    {
        $sql = "SELECT inv.vm, inv.os_name, h.management_unit_id, h.technical_responsible_id,
                       r.name AS technical_responsible_name
                FROM rvtools_vm_inventory inv
                LEFT JOIN hosts_info h ON h.vm = inv.vm
                LEFT JOIN technical_responsibles r ON r.id = h.technical_responsible_id
                WHERE inv.reference_date = ? AND inv.power_state = 'poweredOn'
                  AND inv.included_in_reports = TRUE
                  AND h.management_unit_id IS NOT DISTINCT FROM CAST(? AS INTEGER)";
        $binds = [$date, $managementId > 0 ? $managementId : null];
        if ($responsibleId !== null) {
            $sql .= ' AND h.technical_responsible_id IS NOT DISTINCT FROM CAST(? AS INTEGER)';
            $binds[] = $responsibleId > 0 ? $responsibleId : null;
        }
        if ($vms !== null) {
            $sql .= ' AND inv.vm IN (' . implode(', ', array_fill(0, count($vms), '?')) . ')';
            $binds = [...$binds, ...$vms];
        }
        $sql .= ' ORDER BY inv.vm';
        if ($vms !== null) {
            $sql .= ' FOR SHARE OF inv';
        }
        return $this->db->query($sql, $binds)->getResultArray();
    }

    public function migrate(int $sourceId, ?int $sourceResponsibleId, int $destinationId, string $mode, ?int $responsibleId, mixed $selection): array
    {
        if ($sourceId < 0 || ($sourceResponsibleId !== null && $sourceResponsibleId < 0) || $destinationId <= 0) {
            throw new InvalidArgumentException('Selecione a gerência de origem e uma gerência de destino válida.');
        }
        if ($sourceId === $destinationId && $mode === 'preserve') {
            throw new InvalidArgumentException('Escolha outra gerência ou selecione uma alteração do responsável técnico.');
        }
        if (! in_array($mode, ['preserve', 'assign', 'clear'], true)) {
            throw new InvalidArgumentException('Selecione uma ação válida para o responsável técnico.');
        }
        if (! is_array($selection) || $selection === [] || count($selection) > self::MAX_HOSTS) {
            throw new InvalidArgumentException('Selecione entre 1 e ' . self::MAX_HOSTS . ' hosts por operação.');
        }
        $vms = [];
        foreach ($selection as $vm) {
            if (! is_string($vm) || trim($vm) === '' || mb_strlen($vm) > 255) {
                throw new InvalidArgumentException('A seleção de hosts é inválida. Recarregue a listagem.');
            }
            $vms[] = trim($vm);
        }
        $vms = array_values(array_unique($vms));
        sort($vms, SORT_STRING);
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a operação.');
        }
        try {
            if ($sourceId > 0 && $this->db->query(
                'SELECT id FROM management_units WHERE id = ? AND is_deleted = FALSE FOR SHARE', [$sourceId],
            )->getRowArray() === null) {
                throw new InvalidArgumentException('Gerência de origem não encontrada.');
            }
            if ($this->db->query(
                'SELECT id FROM management_units WHERE id = ? AND is_active = TRUE AND is_deleted = FALSE FOR SHARE', [$destinationId],
            )->getRowArray() === null) {
                throw new InvalidArgumentException('A gerência de destino precisa estar ativa.');
            }
            $allowed = array_column($this->db->query(
                'SELECT r.id FROM technical_responsibles r
                 INNER JOIN management_unit_technical_responsibles rel ON rel.technical_responsible_id = r.id
                 WHERE rel.management_unit_id = ? AND r.is_active = TRUE FOR SHARE OF r, rel', [$destinationId],
            )->getResultArray(), 'id');
            $placeholders = implode(', ', array_fill(0, count($vms), '?'));
            $this->db->query("SELECT vm FROM hosts_info WHERE vm IN ($placeholders) ORDER BY vm FOR UPDATE", $vms);
            $date = $this->db->query('SELECT MAX(reference_date) AS reference_date FROM rvtools_vm_inventory')
                ->getRowArray()['reference_date'] ?? null;
            $hosts = $date === null ? [] : $this->eligible($date, $sourceId, $sourceResponsibleId, $vms);
            if (count($hosts) !== count($vms)) {
                throw new InvalidArgumentException('A seleção mudou ou contém hosts fora dos filtros atuais. Recarregue a listagem.');
            }
            $plan = (new BatchHostManagementPlanner())->plan($hosts, $destinationId, $allowed, $mode, $responsibleId);
            foreach ($plan['updates'] as $index => $update) {
                $before = $hosts[$index];
                $result = $this->db->query(
                    'INSERT INTO hosts_info (vm, management_unit_id, technical_responsible_id, updated_at)
                     VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                     ON CONFLICT (vm) DO UPDATE SET management_unit_id = EXCLUDED.management_unit_id,
                         technical_responsible_id = EXCLUDED.technical_responsible_id, updated_at = EXCLUDED.updated_at
                     WHERE hosts_info.management_unit_id IS NOT DISTINCT FROM CAST(? AS INTEGER)
                       AND hosts_info.technical_responsible_id IS NOT DISTINCT FROM CAST(? AS INTEGER)
                     RETURNING vm',
                    [$update['vm'], $update['management_unit_id'], $update['technical_responsible_id'],
                        $before['management_unit_id'], $before['technical_responsible_id']],
                )->getRowArray();
                if ($result === null) {
                    throw new InvalidArgumentException('Um cadastro foi alterado durante a operação. Recarregue a listagem.');
                }
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir a migração.');
            }
            return ['count' => count($hosts), 'cleared' => $plan['cleared_responsible_count']];
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
