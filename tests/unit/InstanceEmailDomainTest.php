<?php

use App\Libraries\InstanceEmailDomain;
use PHPUnit\Framework\TestCase;

final class InstanceEmailDomainTest extends TestCase
{
    private string|false $previousDomain;

    protected function setUp(): void
    {
        $this->previousDomain = getenv('emailTest.domain');
        putenv('emailTest.domain= @MAIL.EXAMPLE.ORG ');
    }

    protected function tearDown(): void
    {
        putenv($this->previousDomain === false ? 'emailTest.domain' : 'emailTest.domain=' . $this->previousDomain);
    }

    public function testRequiresExactConfiguredDomain(): void
    {
        self::assertSame('mail.example.org', InstanceEmailDomain::domain());
        self::assertTrue(InstanceEmailDomain::matches('Admin@MAIL.EXAMPLE.ORG'));
        foreach ([
            'admin@other.example.org', 'admin@sub.mail.example.org',
            'admin@mail.example.org.attacker.org', 'admin@notmail.example.org',
            'admin@mail.example.org,other@mail.example.org', "admin@mail.example.org\r\nBcc:other@example.org",
        ] as $email) {
            self::assertFalse(InstanceEmailDomain::matches($email));
        }
    }

    public function testUnsetDomainHasNoOrganizationSpecificFallback(): void
    {
        putenv('emailTest.domain');
        $this->expectException(InvalidArgumentException::class);
        InstanceEmailDomain::domain();
    }

    public function testInvalidDomainBlocksDelivery(): void
    {
        putenv('emailTest.domain=https://mail.example.org');
        $this->expectException(InvalidArgumentException::class);
        InstanceEmailDomain::matches('admin@mail.example.org');
    }
}
