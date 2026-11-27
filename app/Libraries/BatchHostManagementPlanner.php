<?php

namespace App\Libraries;

final class BatchHostManagementPlanner
{
    public function plan(array $hosts, int $destinationManagementUnitId, array $allowedResponsibleIds, string $mode = 'preserve', ?int $destinationResponsibleId = null): array
    {
        $allowed = array_fill_keys(array_map('intval', $allowedResponsibleIds), true);
        if (! in_array($mode, ['preserve', 'assign', 'clear'], true)
            || ($mode === 'assign' && ($destinationResponsibleId === null || ! isset($allowed[$destinationResponsibleId])))) {
            throw new \InvalidArgumentException('Selecione um responsável ativo vinculado à gerência de destino.');
        }
        $updates = [];
        $clearedResponsibleCount = 0;

        foreach ($hosts as $host) {
            $vm = trim((string) ($host['vm'] ?? ''));
            if ($vm === '') {
                continue;
            }

            $responsibleId = (int) ($host['technical_responsible_id'] ?? 0);
            $nextResponsible = match ($mode) {
                'assign' => $destinationResponsibleId,
                'clear' => null,
                default => $responsibleId > 0 && isset($allowed[$responsibleId]) ? $responsibleId : null,
            };
            if ($responsibleId > 0 && $nextResponsible === null) {
                $clearedResponsibleCount++;
            }

            $updates[] = [
                'vm' => $vm,
                'management_unit_id' => $destinationManagementUnitId,
                'technical_responsible_id' => $nextResponsible,
            ];
        }

        return [
            'updates' => $updates,
            'cleared_responsible_count' => $clearedResponsibleCount,
        ];
    }
}
