<?php

namespace App\Controllers;

use App\Libraries\BatchTechnicalResponsibleAssignment;
use App\Models\ManagementUnitModel;
use CodeIgniter\Controller;
use InvalidArgumentException;
use Throwable;

class BatchTechnicalResponsibleController extends Controller
{
    public function index()
    {
        $managementId = $this->id($this->request->getGet('management_unit_id'));
        $sourceId = $this->id($this->request->getGet('source_responsible_id'));
        $db = db_connect();
        $managementUnits = (new ManagementUnitModel())->where('is_deleted', false)->where('is_active', true)
            ->orderBy('name', 'ASC')->findAll();
        $responsibles = $managementId > 0 ? $db->query(
            'SELECT r.id, r.name, r.is_active FROM technical_responsibles r
             INNER JOIN management_unit_technical_responsibles rel ON rel.technical_responsible_id = r.id
             WHERE rel.management_unit_id = ? ORDER BY r.name', [$managementId],
        )->getResultArray() : [];
        $inventory = (new BatchTechnicalResponsibleAssignment($db))->hosts($managementId, $sourceId);
        return view('admin/batch_technical_responsible', compact('managementId', 'sourceId', 'managementUnits', 'responsibles') + $inventory + [
            'message' => session()->getFlashdata('batch_responsible_message'),
            'error' => session()->getFlashdata('batch_responsible_error'),
        ]);
    }

    public function assign()
    {
        $managementId = $this->id($this->request->getPost('management_unit_id'));
        $sourceId = $this->id($this->request->getPost('source_responsible_id'));
        $destinationId = $this->id($this->request->getPost('destination_responsible_id'));
        try {
            $sourceInput = $this->request->getPost('source_responsible_id');
            if (! is_scalar($sourceInput) || filter_var($sourceInput, FILTER_VALIDATE_INT) === false || (int) $sourceInput < 0) {
                throw new InvalidArgumentException('Selecione um responsável atual válido ou a opção sem responsável técnico.');
            }
            $count = (new BatchTechnicalResponsibleAssignment(db_connect()))->assign(
                $managementId, $sourceId, $destinationId, $this->request->getPost('vms'),
            );
            session()->setFlashdata('batch_responsible_message', 'Responsável técnico atribuído a ' . $count . ' host(s) com sucesso.');
        } catch (InvalidArgumentException $exception) {
            session()->setFlashdata('batch_responsible_error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Falha na atribuição em lote de responsável técnico; tipo: {type}.', ['type' => get_class($exception)]);
            session()->setFlashdata('batch_responsible_error', 'Não foi possível atribuir o responsável técnico. Nenhum host foi alterado.');
        }
        return redirect()->to(site_url('admin/host-responsible-assignment?' . http_build_query([
            'management_unit_id' => $managementId, 'source_responsible_id' => $sourceId,
        ])));
    }

    private function id(mixed $value): int
    {
        return is_scalar($value) && filter_var($value, FILTER_VALIDATE_INT) !== false ? max(0, (int) $value) : 0;
    }
}
