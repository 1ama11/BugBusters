<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Services\PasswordPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Password policy (NFR-9, Table 7; letter + digit is an extension). Owner: Ahmed. */
final class PasswordPolicyTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function passwords(): array
    {
        return [
            'valid'          => ['Password123', null],
            'exactly 8'      => ['abcdefg1', null],
            'too short'      => ['abc12', 'Password must be at least 8 characters.'],
            'digits only'    => ['12345678', 'Password must contain at least one letter and one digit.'],
            'letters only'   => ['abcdefgh', 'Password must contain at least one letter and one digit.'],
        ];
    }

    #[DataProvider('passwords')]
    public function testPolicy(string $password, ?string $expected): void
    {
        $this->assertSame($expected, PasswordPolicy::check($password));
    }
}
