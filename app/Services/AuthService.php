<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\LoginAttemptRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;

/**
 * Sign-in, registration and password changes. Knows nothing about sessions or HTTP,
 * so it can be unit-tested with in-memory repositories.
 */
final class AuthService
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly LoginAttemptRepositoryInterface $attempts,
    ) {
    }

    public function attempt(string $email, string $password, string $ip): AuthResult
    {
        $email = strtolower(trim($email));

        // 1. Throttling: 5 failures per email + IP in 15 minutes blocks further tries
        if ($this->attempts->countRecent($email, $ip, self::WINDOW_MINUTES) >= self::MAX_ATTEMPTS) {
            return AuthResult::failure(AuthResult::THROTTLED);
        }

        // 2. Credentials. Unknown email and wrong password give the SAME result,
        //    so attackers cannot find out which emails have accounts.
        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            $this->attempts->add($email, $ip);
            return AuthResult::failure(AuthResult::INVALID);
        }

        // 3. Inactive accounts cannot sign in (FR-1.4, FR-2.13)
        if (!$user->isActive()) {
            return AuthResult::failure(AuthResult::INACTIVE);
        }

        $this->attempts->clear($email, $ip);
        $this->users->recordLogin($user->id);
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->update($user->id, ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return AuthResult::success($user);
    }

    /**
     * Create an account from already validated form data (UR-1.1, UR-1.2).
     * @param array{name: string, email: string, password: string, role: string} $data
     */
    public function register(array $data): User
    {
        if (!in_array($data['role'], User::PUBLIC_ROLES, true)) {
            throw new \InvalidArgumentException('This role cannot be chosen at registration.');
        }
        $id = $this->users->create([
            'name'          => $data['name'],
            'email'         => strtolower($data['email']),
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'          => $data['role'],
        ]);
        $this->users->recordLogin($id);
        return $this->users->find($id) ?? throw new \RuntimeException('User was not created.');
    }

    /** Returns an error message, or null when the password was changed. */
    public function changePassword(User $user, string $current, string $new): ?string
    {
        if (!password_verify($current, $user->passwordHash)) {
            return 'Your current password is incorrect.';
        }
        $policyError = PasswordPolicy::check($new);
        if ($policyError !== null) {
            return $policyError;
        }
        $this->users->update($user->id, ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        return null;
    }
}
