<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

final class DailyHostAlertSchedule
{
    public const TIMEZONE = 'America/Cuiaba';

    public function due(array $configuration, ?array $run, DateTimeImmutable $now): bool
    {
        $time = (string) ($configuration['time'] ?? '');
        if (empty($configuration['enabled'])
            || filter_var($configuration['recipient'] ?? '', FILTER_VALIDATE_EMAIL) === false
            || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)
            || $now->setTimezone(new DateTimeZone(self::TIMEZONE))->format('H:i') < $time) {
            return false;
        }
        if ($run === null) {
            return true;
        }
        // An interrupted delivery is not retried blindly: SMTP may have accepted it.
        if (in_array($run['status'], ['sent', 'empty', 'running'], true)) {
            return false;
        }
        $attemptedAt = new DateTimeImmutable($run['attempted_at'], new DateTimeZone('UTC'));
        return $attemptedAt->getTimestamp() <= $now->getTimestamp() - 900;
    }
}
