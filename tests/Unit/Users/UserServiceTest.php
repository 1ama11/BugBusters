<?php

declare(strict_types=1);

namespace Tests\Unit\Users;

use App\Models\User;
use App\Services\BusinessRuleException;
use App\Services\UserService;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\InMemoryUserRepository;
use Tests\Fakes\Make;

/** User management guard rails (FR-2.10, FR-2.11, FR-2.12). Owner: Ali. */
final class UserServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private UserService $service;
    private User $admin;

    protected function setUp(): void
    {
        $this->admin = Make::user(1, User::ROLE_ADMIN);
        $this->users = (new InMemoryUserRepository())->add($this->admin, Make::user(3, User::ROLE_DEVELOPER));
        $this->service = new UserService($this->users);
    }

    private function data(User $u, array $changes): array
    {
        return $changes + ['name' => $u->name, 'job_title' => '', 'role' => $u->role, 'status' => $u->status];
    }

    public function testAdminCanChangeAnotherUsersRole(): void
    {
        $this->service->update($this->admin, $this->users->find(3), $this->data($this->users->find(3), ['role' => User::ROLE_TESTER]));
        $this->assertSame(User::ROLE_TESTER, $this->users->find(3)->role);
    }

    public function testAdminCannotChangeOwnRole(): void
    {
        $this->users->add(Make::user(2, User::ROLE_ADMIN)); // even with a second admin
        $this->expectException(BusinessRuleException::class);
        $this->service->update($this->admin, $this->admin, $this->data($this->admin, ['role' => User::ROLE_PM]));
    }

    public function testAdminCannotDeactivateThemselves(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->service->toggleStatus($this->admin, $this->admin);
    }

    public function testLastActiveAdminCannotBeDemotedByAnotherAdmin(): void
    {
        $inactiveAdmin = Make::user(2, User::ROLE_ADMIN, 'Inactive');
        $this->users->add($inactiveAdmin);
        $this->expectExceptionMessage('at least one active administrator');
        // the inactive admin's view does not matter: the target is the only ACTIVE admin
        $this->service->update($inactiveAdmin, $this->admin, $this->data($this->admin, ['role' => User::ROLE_PM]));
    }

    public function testToggleStatusDeactivatesAndReactivates(): void
    {
        $this->assertSame('Inactive', $this->service->toggleStatus($this->admin, $this->users->find(3)));
        $this->assertSame('Active', $this->service->toggleStatus($this->admin, $this->users->find(3)));
    }

    public function testUserWithActivityIsNotDeleted(): void
    {
        $this->users->withActivity = [3];
        try {
            $this->service->delete($this->admin, $this->users->find(3));
            $this->fail('Expected a BusinessRuleException');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Deactivate the account instead', $e->getMessage());
        }
        $this->assertNotNull($this->users->find(3));
    }

    public function testUserWithoutActivityIsDeleted(): void
    {
        $this->service->delete($this->admin, $this->users->find(3));
        $this->assertNull($this->users->find(3));
    }
}
