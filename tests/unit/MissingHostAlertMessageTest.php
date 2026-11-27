<?php

use App\Libraries\MissingHostAlertMessage;
use PHPUnit\Framework\TestCase;

final class MissingHostAlertMessageTest extends TestCase
{
    public function testMissingFieldsAndDetailsLinkAreIncludedAndEscaped(): void
    {
        $html = (new MissingHostAlertMessage())->render('2026-11-27', [[
            'vm' => '<script>alert(1)</script>&vm',
            'os_name' => 'Linux <test>',
            'management_unit' => null,
            'technical_responsible' => 'Responsável & equipe',
        ]], 'https://rvscope.example.org/reports/buscar');
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('Responsável &amp; equipe', $html);
        self::assertStringContainsString('Não informado', $html);
        self::assertStringContainsString('VMs com pendências: 1', $html);
        self::assertStringContainsString('date=2026-11-27&amp;q=%3Cscript%3E', $html);
        self::assertStringContainsString('Detalhes do host', $html);
    }

    public function testBothMissingFieldsAreVisible(): void
    {
        $html = (new MissingHostAlertMessage())->render('2026-11-27', [[
            'vm' => 'vm01', 'os_name' => 'Linux',
            'management_unit' => null, 'technical_responsible' => null,
        ]], 'https://rvscope.example.org/reports/buscar');
        self::assertSame(2, substr_count($html, 'Não informado'));
    }
}
