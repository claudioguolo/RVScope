<?php

use App\Libraries\DailyHostAlertSchedule;
use PHPUnit\Framework\TestCase;

final class DailyHostAlertScheduleTest extends TestCase
{
    private function configuration(): array
    {
        return ['enabled' => true, 'recipient' => 'admin@example.org', 'time' => '08:00'];
    }

    public function testDisabledOrInvalidConfigurationDoesNotSend(): void
    {
        $schedule = new DailyHostAlertSchedule();
        $now = new DateTimeImmutable('2026-11-27T13:00:00Z');
        foreach ([['enabled' => false], ['recipient' => 'invalid'], ['recipient' => ''], ['time' => '25:00']] as $override) {
            self::assertFalse($schedule->due(array_replace($this->configuration(), $override), null, $now));
        }
    }

    public function testScheduleUsesCuiabaAndCatchesUpAfterDowntime(): void
    {
        $schedule = new DailyHostAlertSchedule();
        self::assertFalse($schedule->due($this->configuration(), null, new DateTimeImmutable('2026-11-27T11:59:00Z')));
        self::assertTrue($schedule->due($this->configuration(), null, new DateTimeImmutable('2026-11-27T12:00:00Z')));
        self::assertTrue($schedule->due($this->configuration(), null, new DateTimeImmutable('2026-11-27T21:00:00Z')));
    }

    public function testCompletedAndInterruptedRunsAreNotRepeated(): void
    {
        $schedule = new DailyHostAlertSchedule();
        foreach (['sent', 'empty', 'running'] as $status) {
            self::assertFalse($schedule->due($this->configuration(), [
                'status' => $status, 'attempted_at' => '2026-11-27 12:00:00',
            ], new DateTimeImmutable('2026-11-27T15:00:00Z')));
        }
    }

    public function testFailedDeliveryWaitsFifteenMinutes(): void
    {
        $schedule = new DailyHostAlertSchedule();
        $run = ['status' => 'failed', 'attempted_at' => '2026-11-27 12:00:00'];
        self::assertFalse($schedule->due($this->configuration(), $run, new DateTimeImmutable('2026-11-27T12:14:59Z')));
        self::assertTrue($schedule->due($this->configuration(), $run, new DateTimeImmutable('2026-11-27T12:15:00Z')));
    }
}
