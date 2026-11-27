<?php

use App\Models\AppSettingModel;
use PHPUnit\Framework\TestCase;

final class MissingHostAlertSettingsTest extends TestCase
{
    public function testDefaultIsDisabledWithoutARecipient(): void
    {
        $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['value'])->getMock();
        $settings->method('value')->willReturnCallback(static fn(string $key, string $default = ''): string => $default);
        self::assertSame(['enabled' => false, 'recipient' => '', 'time' => '08:00'], $settings->missingHostAlertConfiguration());
    }

    public function testInvalidSettingsAreRejectedBeforeAnyDatabaseWrite(): void
    {
        $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['value'])->getMock();
        $this->expectException(InvalidArgumentException::class);
        $settings->setMissingHostAlertConfiguration(true, 'not-an-email', '08:00');
    }
}
