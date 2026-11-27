<?php

namespace App\Commands;

use App\Libraries\DailyMissingHostAlert;
use App\Libraries\SmtpMailer;
use App\Models\AppSettingModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SendDailyMissingHostAlert extends BaseCommand
{
    protected $group = 'RVScope';
    protected $name = 'rvscope:alert-missing-host-data';
    protected $description = 'Verifica o horário e envia o alerta diário de VMs sem gerência ou responsável técnico.';
    protected $usage = 'rvscope:alert-missing-host-data [--preview]';
    protected $options = ['--preview' => 'Consulta somente a data e a quantidade de pendências; não envia nem grava.'];

    public function run(array $params)
    {
        try {
            $service = new DailyMissingHostAlert(db_connect(), new AppSettingModel(), new SmtpMailer());
            if (CLI::getOption('preview') !== null) {
                $pending = $service->pending();
                CLI::write('Coleta: ' . ($pending['date'] ?? 'nenhuma') . '; VMs com pendências: ' . count($pending['rows']));
                return EXIT_SUCCESS;
            }
            $status = $service->run();
            if ($status === 'sent') {
                CLI::write('Alerta diário de cadastro incompleto enviado.');
            }
            return EXIT_SUCCESS;
        } catch (\Throwable $exception) {
            // Do not print raw database or SMTP exceptions and their connection details.
            log_message('error', 'Alerta diário de cadastro incompleto falhou; verifique o banco, as migrations e o SMTP.');
            CLI::error('Não foi possível concluir o alerta diário. Verifique o banco, as migrations e o SMTP.');
            return EXIT_ERROR;
        }
    }
}
