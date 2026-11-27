<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

final class VmChangeIndex
{
    public function __construct(private BaseConnection $db)
    {
    }

    /** Rebuild after inventory changes, never during report reads. */
    public function rebuild(?string $fromDate = null): void
    {
        $this->db->transBegin();
        try {
            $builder = $this->db->table('rvtools_vm_change_summary');
            if ($fromDate !== null) {
                $builder->where('reference_date >=', $fromDate)->delete();
            } else {
                $builder->emptyTable();
            }
            $sql = <<<'SQL'
            WITH inventory_dates AS (
                SELECT reference_date,
                       LAG(reference_date) OVER (ORDER BY reference_date) AS previous_date
                FROM (
                    SELECT DISTINCT reference_date
                    FROM rvtools_vm_inventory
                    WHERE included_in_reports = TRUE
                ) dates
            ),
            selected_dates AS (
                SELECT * FROM inventory_dates
                WHERE (? = '' OR reference_date >= CAST(NULLIF(?, '') AS date))
            ),
            inventory_changes AS (
                SELECT current_inventory.reference_date,
                       current_inventory.os_name,
                       'new' AS change_type
                FROM selected_dates inventory_dates
                INNER JOIN rvtools_vm_inventory current_inventory
                    ON current_inventory.reference_date = inventory_dates.reference_date
                   AND current_inventory.included_in_reports = TRUE
                LEFT JOIN rvtools_vm_inventory previous_inventory
                    ON previous_inventory.reference_date = inventory_dates.previous_date
                   AND previous_inventory.vm = current_inventory.vm
                   AND previous_inventory.included_in_reports = TRUE
                WHERE inventory_dates.previous_date IS NOT NULL
                  AND previous_inventory.id IS NULL

                UNION ALL

                SELECT inventory_dates.reference_date,
                       previous_inventory.os_name,
                       'removed' AS change_type
                FROM selected_dates inventory_dates
                INNER JOIN rvtools_vm_inventory previous_inventory
                    ON previous_inventory.reference_date = inventory_dates.previous_date
                   AND previous_inventory.included_in_reports = TRUE
                LEFT JOIN rvtools_vm_inventory current_inventory
                    ON current_inventory.reference_date = inventory_dates.reference_date
                   AND current_inventory.vm = previous_inventory.vm
                   AND current_inventory.included_in_reports = TRUE
                WHERE inventory_dates.previous_date IS NOT NULL
                  AND current_inventory.id IS NULL
            )
            INSERT INTO rvtools_vm_change_summary (reference_date, os_name, change_type, vm_count)
            SELECT reference_date,
                   os_name,
                   change_type,
                   COUNT(*) AS vm_count
            FROM inventory_changes
            GROUP BY reference_date, os_name, change_type
            SQL;
            $this->db->query($sql, [$fromDate ?? '', $fromDate ?? '']);
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Falha ao atualizar o índice de alterações das VMs.');
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
