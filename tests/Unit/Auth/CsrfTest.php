<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

/** CSRF tokens (NFR-8). Owner: Ahmed. */
final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsRandomAndStableWithinASession(): void
    {
        $token = Csrf::token();
        $this->assertSame(64, strlen($token));
        $this->assertSame($token, Csrf::token());
    }

    public function testCorrectTokenIsAccepted(): void
    {
        $this->assertTrue(Csrf::verify(Csrf::token()));
    }

    public function testWrongMissingOrEmptyTokenIsRejected(): void
    {
        Csrf::token();
        $this->assertFalse(Csrf::verify('forged'));
        $this->assertFalse(Csrf::verify(null));
        $this->assertFalse(Csrf::verify(''));
    }

    public function testNoTokenInSessionRejectsEverything(): void
    {
        $this->assertFalse(Csrf::verify(''));
        $this->assertFalse(Csrf::verify('anything'));
    }
}
