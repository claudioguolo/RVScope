<?php

use App\Libraries\DailyMissingHostAlert;
use App\Libraries\SmtpMailer;
use App\Models\AppSettingModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use PHPUnit\Framework\TestCase;

final class MissingHostAlertDomainTest extends TestCase
{
    public function testSendingDomainDoesNotRestrictDailyRecipient(): void
    {
        $previousDomain = getenv('emailTest.domain');
        putenv('emailTest.domain');
        try {
            $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['missingHostAlertConfiguration'])->getMock();
            $settings->method('missingHostAlertConfiguration')->willReturn([
                'enabled' => true, 'recipient' => 'admin@recipient.example.org', 'time' => '08:00',
            ]);
            $result = $this->createMock(BaseResult::class);
            $result->method('getRowArray')->willReturn(['acquired' => false]);
            $db = $this->createMock(BaseConnection::class);
            // Reaching the lock proves that the recipient passed validation without a sending domain.
            $db->expects(self::once())->method('query')->with('SELECT pg_try_advisory_lock(762819403) AS acquired')->willReturn($result);
            $mailer = $this->createMock(SmtpMailer::class);
            $mailer->expects(self::never())->method('send');
            self::assertSame('skipped', (new DailyMissingHostAlert($db, $settings, $mailer))->run(new DateTimeImmutable('2026-11-27T13:00:00Z')));
        } finally {
            putenv($previousDomain === false ? 'emailTest.domain' : 'emailTest.domain=' . $previousDomain);
        }
    }
}
