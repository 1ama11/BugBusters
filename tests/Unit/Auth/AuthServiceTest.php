<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Models\User;
use App\Services\AuthResult;
use App\Services\AuthService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryLoginAttemptRepository;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\Make;

/** Login (UR-1.3, FR-1.1 to FR-1.4, FR-2.13; throttling is an extension). Owner: Ahmed. */
final class AuthServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private InMemoryLoginAttemptRepository $attempts;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->users = (new InMemoryUserRepository())->add(
            new User(1, 'Admin', 'admin@bugtracker.dev', password_hash('Password123', PASSWORD_DEFAULT, ['cost' => 4]), User::ROLE_ADMIN, 'Active'),
            new User(2, 'James', 'james@bugtracker.dev', password_hash('Password123', PASSWORD_DEFAULT, ['cost' => 4]), User::ROLE_TESTER, 'Inactive'),
        );
        $this->attempts = new InMemoryLoginAttemptRepository();
        $this->auth = new AuthService($this->users, $this->attempts);
    }

    public function testCorrectCredentialsSucceedAndRecordTheLogin(): void
    {
        $result = $this->auth->attempt('  ADMIN@bugtracker.dev ', 'Password123', '127.0.0.1');
        $this->assertTrue($result->succeeded());
        $this->assertSame(1, $result->user?->id);
        $this->assertSame([1], $this->users->logins);
    }

    public function testWrongPasswordAndUnknownEmailGiveTheSameGenericResult(): void
    {
        $wrong = $this->auth->attempt('admin@bugtracker.dev', 'nope', '127.0.0.1');
        $unknown = $this->auth->attempt('ghost@bugtracker.dev', 'Password123', '127.0.0.1');
        $this->assertSame(AuthResult::INVALID, $wrong->status);
        $this->assertSame(AuthResult::INVALID, $unknown->status);
        $this->assertSame($wrong->message(), $unknown->message());
        $this->assertSame([], $this->users->logins);
    }

    public function testInactiveAccountIsBlocked(): void
    {
        $this->assertSame(AuthResult::INACTIVE, $this->auth->attempt('james@bugtracker.dev', 'Password123', '127.0.0.1')->status);
    }

    public function testFiveFailuresThrottleEvenTheCorrectPassword(): void
    {
        for ($i = 0; $i < AuthService::MAX_ATTEMPTS; $i++) {
            $this->auth->attempt('admin@bugtracker.dev', 'wrong', '10.0.0.1');
        }
        $this->assertSame(AuthResult::THROTTLED, $this->auth->attempt('admin@bugtracker.dev', 'Password123', '10.0.0.1')->status);
        // another IP is not affected
        $this->assertTrue($this->auth->attempt('admin@bugtracker.dev', 'Password123', '10.0.0.2')->succeeded());
    }

    public function testRegistrationRefusesAdminRole(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->auth->register(['name' => 'Eve', 'email' => 'eve@x.dev', 'password' => 'Password123', 'role' => User::ROLE_ADMIN]);
    }

    public function testRegistrationHashesThePassword(): void
    {
        $user = $this->auth->register(['name' => 'Mona', 'email' => 'Mona@X.dev', 'password' => 'Password123', 'role' => User::ROLE_TESTER]);
        $this->assertSame('mona@x.dev', $user->email);
        $this->assertNotSame('Password123', $user->passwordHash);
        $this->assertTrue(password_verify('Password123', $user->passwordHash));
    }
}
