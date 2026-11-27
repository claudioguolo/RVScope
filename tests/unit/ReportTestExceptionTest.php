<?php

use App\Libraries\ReportTestException;
use App\Libraries\SmtpDeliveryException;
use PHPUnit\Framework\TestCase;

final class ReportTestExceptionTest extends TestCase
{
    public function testSafeSmtpDiagnosticIsPreserved(): void
    {
        $cause = new SmtpDeliveryException('Falha na autenticação SMTP. Resposta 535.');
        $failure = new ReportTestException('smtp', $cause);
        self::assertStringContainsString($cause->getMessage(), $failure->getMessage());
        self::assertSame('smtp', $failure->stage);
    }

    public function testRawExceptionsDoNotLeakInPublicMessages(): void
    {
        foreach (['database', 'message', 'smtp'] as $stage) {
            $failure = new ReportTestException($stage, new RuntimeException('password=private; SELECT confidential FROM hosts'));
            self::assertStringNotContainsString('private', $failure->getMessage());
            self::assertStringNotContainsString('confidential', $failure->getMessage());
            self::assertSame($stage, $failure->stage);
        }
    }
}
