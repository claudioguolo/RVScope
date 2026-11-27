<?php

namespace App\Libraries;

final class MissingHostAlertMessage
{
    public function render(string $referenceDate, array $rows, string $searchUrl, bool $test = false): string
    {
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"></head><body style="font-family:Arial,sans-serif;color:#243247">'
            . ($test ? '<p><strong>RELATÓRIO DE TESTE — envio manual. Não altera o agendamento diário.</strong></p>' : '')
            . '<h1>RVScope — Cadastro incompleto de VMs</h1><p>Coleta de referência: ' . $escape($referenceDate)
            . '. VMs com pendências: ' . count($rows) . '.</p>'
            . '<p>Complete a gerência e o responsável técnico no cadastro dos hosts. Este aviso será repetido diariamente enquanto houver pendências.</p>'
            . ($rows === [] ? '<p>Nenhuma VM com pendências na coleta consultada.</p>' : '')
            . '<table cellpadding="8" cellspacing="0" border="1"><thead><tr><th>VM</th><th>Sistema operacional</th><th>Gerência</th><th>Responsável técnico</th><th>Ação</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $link = $searchUrl . '?' . http_build_query(['date' => $referenceDate, 'q' => $row['vm']]);
            $html .= '<tr><td>' . $escape((string) $row['vm']) . '</td><td>' . $escape((string) $row['os_name'])
                . '</td><td>' . $escape((string) ($row['management_unit'] ?? 'Não informado'))
                . '</td><td>' . $escape((string) ($row['technical_responsible'] ?? 'Não informado'))
                . '</td><td><a style="display:inline-block;background:#245b78;color:white;padding:6px 10px;text-decoration:none;border-radius:4px" href="'
                . $escape($link) . '">Detalhes do host</a></td></tr>';
        }
        return $html . '</tbody></table><p>Somente VMs ligadas e incluídas nos relatórios. As permissões habituais se aplicam ao abrir o sistema.</p></body></html>';
    }
}
