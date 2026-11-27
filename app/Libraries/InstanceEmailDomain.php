<?php

namespace App\Libraries;

use InvalidArgumentException;

final class InstanceEmailDomain
{
    public static function domain(): string
    {
        $configured = function_exists('env')
            ? env('emailTest.domain', '')
            : (getenv('emailTest.domain') !== false ? getenv('emailTest.domain') : '');
        if (! is_string($configured)) {
            throw new InvalidArgumentException('Configure o domínio padrão da instância em emailTest.domain no ambiente.');
        }
        $domain = strtolower(trim($configured));
        if (str_starts_with($domain, '@')) {
            $domain = substr($domain, 1);
        }
        if ($domain === '' || strlen($domain) > 253
            || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! filter_var('rvscope@' . $domain, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Configure um domínio padrão válido em emailTest.domain no ambiente.');
        }
        return $domain;
    }

    public static function matches(string $address): bool
    {
        return strlen($address) <= 254
            && filter_var($address, FILTER_VALIDATE_EMAIL) !== false
            && str_ends_with(strtolower($address), '@' . self::domain());
    }
}
