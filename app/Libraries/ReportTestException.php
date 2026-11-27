<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

/** Stage-specific public diagnostics; raw exceptions must never reach the interface. */
final class ReportTestException extends RuntimeException
{
    public function __construct(public readonly string $stage, Throwable $cause)
    {
        $message = match ($stage) {
            'database' => 'Consulta do relatório: não foi possível carregar as VMs e seus cadastros. Verifique a conexão com o banco e as migrations do inventário, gerências e responsáveis técnicos.',
            'message' => 'Montagem do relatório: não foi possível gerar a mensagem de teste. Verifique a versão da imagem da aplicação.',
            'smtp' => $cause instanceof SmtpDeliveryException
                ? 'Envio do relatório — SMTP: ' . $cause->getMessage()
                : 'Envio do relatório — SMTP: falha interna ao preparar ou enviar o e-mail. Verifique o SMTP configurado na administração e a chave de criptografia da instância.',
            default => 'Não foi possível iniciar o teste do relatório. Verifique a versão da aplicação.',
        };
        parent::__construct($message, 0, $cause);
    }
}
