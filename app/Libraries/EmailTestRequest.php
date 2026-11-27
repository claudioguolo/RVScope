<?php

namespace App\Libraries;

use InvalidArgumentException;

final class EmailTestRequest
{
    public static function domain(): string
    {
        return InstanceEmailDomain::domain();
    }

    public static function matchesDomain(string $address): bool
    {
        return InstanceEmailDomain::matches($address);
    }

    public static function account(string $localPart): string
    {
        $localPart = trim($localPart);
        $address = $localPart . '@' . self::domain();
        if ($localPart === '' || strlen($localPart) > 64 || str_contains($localPart, '@') || strlen($address) > 254
            || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe somente o nome da conta, sem @ ou domínio.');
        }
        return $address;
    }

    public static function resolve(array $input, string $defaults): array
    {
        $mode = $input['mode'] ?? '';
        if (! is_string($mode) || ! in_array($mode, ['quick', 'custom'], true)) {
            throw new InvalidArgumentException('Selecione Teste Rápido ou Teste Personalizado.');
        }
        $customAccount = $mode === 'custom' && self::selected($input, 'use_custom_account');
        $customRecipients = $mode === 'custom' && self::selected($input, 'use_custom_recipients');
        $recipientInput = $customRecipients ? self::text($input, 'custom_recipients') : $defaults;
        $recipients = EmailTestRecipients::parse($recipientInput);
        if ($recipients === []) {
            throw new InvalidArgumentException($customRecipients
                ? 'Informe pelo menos um destinatário personalizado.'
                : 'Solicite ao administrador o cadastro dos destinatários padrão.');
        }
        $account = null;
        if ($customAccount) {
            $username = self::account(self::text($input, 'username'));
            $password = self::text($input, 'password');
            if ($password === '' || strlen($password) > 4096) {
                throw new InvalidArgumentException('Informe a senha da conta alternativa.');
            }
            $account = ['username' => $username, 'password' => $password];
        }
        return ['recipients' => $recipients, 'account' => $account];
    }

    private static function selected(array $input, string $key): bool
    {
        $value = $input[$key] ?? '0';
        if (! is_string($value) || ! in_array($value, ['0', '1'], true)) {
            throw new InvalidArgumentException('Selecione opções válidas para o teste personalizado.');
        }
        return $value === '1';
    }

    private static function text(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        if (! is_string($value)) {
            throw new InvalidArgumentException('Informe valores válidos para o teste personalizado.');
        }
        return $value;
    }
}
