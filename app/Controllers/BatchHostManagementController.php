<?php

namespace App\Controllers;

use App\Libraries\BatchHostMigration;
use App\Models\ManagementUnitModel;
use CodeIgniter\Controller;
use InvalidArgumentException;
use Throwable;

class BatchHostManagementController extends Controller
{
    public function index()
    {
        $sourceId = $this->integer($this->request->getGet('source_management_unit_id'), -1);
        $sourceResponsibleId = $this->responsibleFilter($this->request->getGet('source_responsible_id'));
        $managementUnits = (new ManagementUnitModel())->where('is_deleted', false)
            ->orderBy('is_active', 'DESC')->orderBy('name', 'ASC')->findAll();
        $relationships = db_connect()->query(
            'SELECT r.id, r.name, r.is_active, rel.management_unit_id
             FROM technical_responsibles r
             INNER JOIN management_unit_technical_responsibles rel ON rel.technical_responsible_id = r.id
             ORDER BY r.name',
        )->getResultArray();
        $inventory = (new BatchHostMigration(db_connect()))->hosts($sourceId, $sourceResponsibleId);
        return view('admin/batch_host_management', compact('sourceId', 'sourceResponsibleId', 'managementUnits', 'relationships') + $inventory + [
            'message' => session()->getFlashdata('batch_management_message'),
            'error' => session()->getFlashdata('batch_management_error'),
        ]);
    }

    public function migrate()
    {
        $sourceId = $this->integer($this->request->getPost('source_management_unit_id'), -1);
        $sourceResponsibleId = $this->responsibleFilter($this->request->getPost('source_responsible_id'));
        try {
            $sourceInput = $this->request->getPost('source_responsible_id');
            if ($sourceInput !== 'all' && $this->integer($sourceInput, -1) < 0) {
                throw new InvalidArgumentException('Selecione um filtro de responsável atual válido.');
            }
            $destinationInput = $this->request->getPost('destination_management_unit_id');
            $destinationId = $destinationInput === 'keep' ? $sourceId : $this->integer($destinationInput, 0);
            $mode = $this->request->getPost('responsible_action');
            $result = (new BatchHostMigration(db_connect()))->migrate(
                $sourceId, $sourceResponsibleId, $destinationId, is_string($mode) ? $mode : '',
                $this->integer($this->request->getPost('destination_responsible_id'), 0), $this->request->getPost('vms'),
            );
            $message = $result['count'] . ' host(s) atualizado(s) com sucesso.';
            if ($result['cleared'] > 0) {
                $message .= ' Responsável técnico removido de ' . $result['cleared'] . ' host(s).';
            }
            session()->setFlashdata('batch_management_message', $message);
        } catch (InvalidArgumentException $exception) {
            session()->setFlashdata('batch_management_error', $exception->getMessage() . ' Nenhum host foi alterado.');
        } catch (Throwable $exception) {
            log_message('error', 'Falha na migração unificada de hosts; tipo: {type}.', ['type' => get_class($exception)]);
            session()->setFlashdata('batch_management_error', 'Não foi possível atualizar os hosts. Nenhum host foi alterado.');
        }
        return redirect()->to(site_url('admin/host-management-migration?' . http_build_query([
            'source_management_unit_id' => $sourceId, 'source_responsible_id' => $sourceResponsibleId ?? 'all',
        ])));
    }

    public function legacyResponsible()
    {
        $input = strtoupper($this->request->getMethod()) === 'POST'
            ? $this->request->getPost() : $this->request->getGet();
        if (strtoupper($this->request->getMethod()) === 'POST') {
            session()->setFlashdata('batch_management_error', 'As funções foram unificadas. Recarregue a seleção e confirme na tela Migrar hosts.');
        }
        return redirect()->to(site_url('admin/host-management-migration?' . http_build_query([
            'source_management_unit_id' => $this->integer($input['management_unit_id'] ?? null, -1),
            'source_responsible_id' => $this->integer($input['source_responsible_id'] ?? null, 0),
        ])));
    }

    private function integer(mixed $value, int $default): int
    {
        return is_scalar($value) && filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value >= 0 ? (int) $value : $default;
    }

    private function responsibleFilter(mixed $value): ?int
    {
        return $value === null || $value === 'all' ? null : $this->integer($value, 0);
    }
}
