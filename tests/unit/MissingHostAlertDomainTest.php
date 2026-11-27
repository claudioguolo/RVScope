<?php

use App\Libraries\DailyMissingHostAlert;
use App\Libraries\SmtpMailer;
use App\Models\AppSettingModel;
use CodeIgniter\Database\BaseConnection;
use PHPUnit\Framework\TestCase;

final class MissingHostAlertDomainTest extends TestCase
{
    private string|false $previousDomain;

    protected function setUp(): void
    {
        $this->previousDomain = getenv('emailTest.domain');
        putenv('emailTest.domain=new.example.org');
    }

    protected function tearDown(): void
    {
        putenv($this->previousDomain === false ? 'emailTest.domain' : 'emailTest.domain=' . $this->previousDomain);
    }

    public function testSavingAnotherDomainIsRejectedBeforeWriting(): void
    {
        $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['value'])->getMock();
        $this->expectException(InvalidArgumentException::class);
        $settings->setMissingHostAlertConfiguration(true, 'admin@old.example.org', '08:00');
    }

    public function testDomainChangeBlocksSavedRecipientBeforeDatabaseOrSmtpWork(): void
    {
        $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['missingHostAlertConfiguration'])->getMock();
        $settings->method('missingHostAlertConfiguration')->willReturn([
            'enabled' => true, 'recipient' => 'admin@old.example.org', 'time' => '08:00',
        ]);
        $db = $this->createMock(BaseConnection::class);
        $db->expects(self::never())->method('query');
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->expects(self::never())->method('send');
        $this->expectException(RuntimeException::class);
        (new DailyMissingHostAlert($db, $settings, $mailer))->run(new DateTimeImmutable('2026-11-27T13:00:00Z'));
    }
}
