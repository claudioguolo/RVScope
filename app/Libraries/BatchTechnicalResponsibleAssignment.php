<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class BatchTechnicalResponsibleAssignment
{
    public const MAX_HOSTS = 500;

    public function __construct(private BaseConnection $db)
    {
    }

    public function hosts(int $managementId, int $sourceId): array
    {
        $date = $this->db->query('SELECT MAX(reference_date) AS reference_date FROM rvtools_vm_inventory')
            ->getRowArray()['reference_date'] ?? null;
        if ($date === null || $managementId <= 0) {
            return ['date' => $date, 'hosts' => []];
        }
        $hosts = $this->db->query(
            "SELECT inv.vm, inv.os_name, r.name AS technical_responsible_name
             FROM rvtools_vm_inventory inv
             INNER JOIN hosts_info h ON h.vm = inv.vm
             INNER JOIN management_units mu ON mu.id = h.management_unit_id
             LEFT JOIN technical_responsibles r ON r.id = h.technical_responsible_id
             WHERE inv.reference_date = ? AND inv.power_state = 'poweredOn'
               AND inv.included_in_reports = TRUE AND mu.is_deleted = FALSE AND mu.is_active = TRUE
               AND h.management_unit_id = ?
               AND h.technical_responsible_id IS NOT DISTINCT FROM CAST(? AS INTEGER)
             ORDER BY inv.vm",
            [$date, $managementId, $sourceId > 0 ? $sourceId : null],
        )->getResultArray();
        return ['date' => $date, 'hosts' => $hosts];
    }

    public function assign(int $managementId, int $sourceId, int $destinationId, mixed $selection): int
    {
        if ($managementId <= 0 || $sourceId < 0 || $destinationId <= 0 || $sourceId === $destinationId) {
            throw new InvalidArgumentException('Selecione uma gerência e responsáveis de origem e destino diferentes.');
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
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a operação.');
        }
        try {
            $destination = $this->db->query(
                'SELECT r.id FROM technical_responsibles r
                 INNER JOIN management_unit_technical_responsibles rel ON rel.technical_responsible_id = r.id
                 INNER JOIN management_units mu ON mu.id = rel.management_unit_id
                 WHERE mu.id = ? AND r.id = ? AND r.is_active = TRUE
                   AND mu.is_active = TRUE AND mu.is_deleted = FALSE
                 FOR SHARE OF r, rel, mu',
                [$managementId, $destinationId],
            )->getRowArray();
            if ($destination === null) {
                throw new InvalidArgumentException('O destino precisa ser um responsável ativo vinculado à gerência ativa selecionada.');
            }
            $placeholders = implode(', ', array_fill(0, count($vms), '?'));
            $rows = $this->db->query(
                "UPDATE hosts_info h SET technical_responsible_id = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE h.management_unit_id = ?
                   AND h.technical_responsible_id IS NOT DISTINCT FROM CAST(? AS INTEGER)
                   AND h.vm IN ($placeholders)
                   AND EXISTS (
                       SELECT 1 FROM rvtools_vm_inventory inv
                       WHERE inv.vm = h.vm AND inv.power_state = 'poweredOn' AND inv.included_in_reports = TRUE
                         AND inv.reference_date = (SELECT MAX(reference_date) FROM rvtools_vm_inventory)
                   )
                 RETURNING h.vm",
                [$destinationId, $managementId, $sourceId > 0 ? $sourceId : null, ...$vms],
            )->getResultArray();
            if (count($rows) !== count($vms)) {
                throw new InvalidArgumentException('A seleção mudou ou contém hosts fora dos filtros atuais. Nenhum host foi alterado. Recarregue a listagem.');
            }
            if (! $this->db->transStatus()) {
                throw new RuntimeException('Falha ao atualizar os responsáveis técnicos.');
            }
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir a operação.');
            }
            return count($rows);
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
