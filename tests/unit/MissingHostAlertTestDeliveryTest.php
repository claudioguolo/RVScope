<?php

use App\Libraries\DailyMissingHostAlert;
use App\Libraries\SmtpMailer;
use App\Models\AppSettingModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use PHPUnit\Framework\TestCase;

final class MissingHostAlertTestDeliveryTest extends TestCase
{
    private function settings(string $recipient = 'admin@recipient.example.org'): AppSettingModel
    {
        $settings = $this->getMockBuilder(AppSettingModel::class)->disableOriginalConstructor()->onlyMethods(['missingHostAlertConfiguration'])->getMock();
        $settings->method('missingHostAlertConfiguration')->willReturn([
            'enabled' => false, 'recipient' => $recipient, 'time' => '23:59',
        ]);
        return $settings;
    }

    private function database(?string $date, array $rows = []): BaseConnection
    {
        $db = $this->createMock(BaseConnection::class);
        $dateResult = $this->createMock(BaseResult::class);
        $dateResult->method('getRowArray')->willReturn(['reference_date' => $date]);
        $rowResult = $this->createMock(BaseResult::class);
        $rowResult->method('getResultArray')->willReturn($rows);
        $db->expects(self::never())->method('table');
        $db->expects(self::exactly($date === null ? 1 : 2))->method('query')
            ->willReturnCallback(static function (string $sql) use ($dateResult, $rowResult) {
                self::assertStringStartsWith('SELECT ', $sql);
                self::assertStringNotContainsString('daily_host_alert_runs', $sql);
                return str_contains($sql, 'MAX(reference_date)') ? $dateResult : $rowResult;
            });
        return $db;
    }

    public function testManualTestIncludesActualPendingHostsWhileDailyAlertIsDisabled(): void
    {
        $db = $this->database('2026-11-27', [[
            'vm' => 'vm01', 'os_name' => 'Linux', 'management_unit' => null, 'technical_responsible' => null,
        ]]);
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->expects(self::once())->method('send')->with(
            'admin@recipient.example.org',
            self::stringContains('[TESTE]'),
            self::callback(static fn(string $message): bool => str_contains($message, 'vm01')
                && str_contains($message, 'RELATÓRIO DE TESTE') && str_contains($message, 'Detalhes do host')),
        );
        (new DailyMissingHostAlert($db, $this->settings(), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
    }

    public function testManualTestSendsAnInformativeMessageEvenWithoutInventory(): void
    {
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->expects(self::once())->method('send')->with(
            'admin@recipient.example.org', self::stringContains('[TESTE]'), self::stringContains('Nenhuma coleta importada'),
        );
        (new DailyMissingHostAlert($this->database(null), $this->settings(), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
    }

    public function testMissingRecipientStopsBeforeReadingDatabaseOrSending(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->expects(self::never())->method('query');
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->expects(self::never())->method('send');
        $this->expectException(InvalidArgumentException::class);
        (new DailyMissingHostAlert($db, $this->settings(''), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
    }

    public function testSmtpFailureDoesNotWriteDailyExecutionState(): void
    {
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->method('send')->willThrowException(new RuntimeException('SMTP indisponível'));
        $this->expectException(RuntimeException::class);
        (new DailyMissingHostAlert($this->database('2026-11-27'), $this->settings(), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
    }
    public function testDatabaseFailureIsIdentifiedBeforeAttemptingSmtp(): void
    {
        $db = $this->createMock(BaseConnection::class);
        $db->method('query')->willThrowException(new RuntimeException('raw SQL failure'));
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->expects(self::never())->method('send');
        try {
            (new DailyMissingHostAlert($db, $this->settings(), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
            self::fail('A consulta deveria ter falhado.');
        } catch (\App\Libraries\ReportTestException $exception) {
            self::assertSame('database', $exception->stage);
            self::assertStringNotContainsString('raw SQL failure', $exception->getMessage());
        }
    }

    public function testSafeSmtpFailureReachesTheDiagnostic(): void
    {
        $mailer = $this->createMock(SmtpMailer::class);
        $mailer->method('send')->willThrowException(new \App\Libraries\SmtpDeliveryException('SMTP está desabilitado.'));
        try {
            (new DailyMissingHostAlert($this->database(null), $this->settings(), $mailer))->sendTest('https://rvscope.example.org/reports/buscar');
            self::fail('O envio deveria ter falhado.');
        } catch (\App\Libraries\ReportTestException $exception) {
            self::assertSame('smtp', $exception->stage);
            self::assertStringContainsString('SMTP está desabilitado.', $exception->getMessage());
        }
    }

}
