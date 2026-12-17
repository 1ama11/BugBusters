<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Project;
use App\Models\User;
use App\Services\PermissionService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Make;

/** Permission matrix (Table 6, FR-0.1 to FR-0.3, NFR-8, NFR-17) and record-level rules. Owner: Ahmed. */
final class PermissionServiceTest extends TestCase
{
    private PermissionService $permissions;

    protected function setUp(): void
    {
        $this->permissions = new PermissionService();
    }

    /** role x key action => allowed? (Table 6) */
    public static function matrix(): array
    {
        $cases = [];
        $expected = [
            //                    Admin  PM     Tester Dev
            'users.manage'    => [true,  false, false, false],
            'settings.system' => [true,  false, false, false],
            'projects.create' => [true,  true,  false, false],
            'bugs.report'     => [true,  true,  true,  false],
            'bugs.assign'     => [true,  true,  true,  false],
            'bugs.delete'     => [true,  true,  false, false],
            'bugs.view'       => [true,  true,  true,  true],
            'reports.view'    => [true,  true,  true,  true],
        ];
        foreach ($expected as $action => $allowed) {
            foreach (User::ROLES as $i => $role) {
                $cases["$role / $action"] = [$role, $action, $allowed[$i]];
            }
        }
        return $cases;
    }

    #[DataProvider('matrix')]
    public function testRoleMatrix(string $role, string $action, bool $allowed): void
    {
        $this->assertSame($allowed, $this->permissions->can(Make::user(1, $role), $action));
    }

    public function testUnknownActionAndInactiveUserAreDenied(): void
    {
        $this->assertFalse($this->permissions->can(Make::user(1, User::ROLE_ADMIN), 'bugs.fly'));
        $this->assertFalse($this->permissions->can(Make::user(1, User::ROLE_ADMIN, 'Inactive'), 'bugs.view'));
    }

    public function testDeveloperCanUpdateOnlyBugsAssignedToThem(): void
    {
        $dev = Make::user(3, User::ROLE_DEVELOPER);
        $this->assertTrue($this->permissions->can($dev, 'bugs.update', Make::bug(1, 'Open', 2, 3)));
        $this->assertFalse($this->permissions->can($dev, 'bugs.update', Make::bug(1, 'Open', 2, 5)), 'IDOR: someone else\'s bug');
    }

    public function testTesterCanUpdateBugsTheyReportedOrAreAssignedTo(): void
    {
        $tester = Make::user(2, User::ROLE_TESTER);
        $this->assertTrue($this->permissions->can($tester, 'bugs.update', Make::bug(1, 'Open', 2)));
        $this->assertTrue($this->permissions->can($tester, 'bugs.update', Make::bug(1, 'Open', 9, 2)));
        $this->assertFalse($this->permissions->can($tester, 'bugs.update', Make::bug(1, 'Open', 9, 5)));
    }

    public function testProjectManagerEditsOnlyOwnProjects(): void
    {
        $pm = Make::user(4, User::ROLE_PM);
        $own = new Project(1, 'CP', 'Customer Portal', '', 'Active', 4);
        $other = new Project(2, 'MA', 'Mobile App', '', 'Active', 7);
        $this->assertTrue($this->permissions->can($pm, 'projects.edit', $own));
        $this->assertFalse($this->permissions->can($pm, 'projects.edit', $other));
        $this->assertTrue($this->permissions->can(Make::user(1, User::ROLE_ADMIN), 'projects.delete', $other));
    }

    public function testCommentsAndAttachmentsBelongToTheirAuthor(): void
    {
        $comment = new Comment(1, 1, 3, 'text');
        $file = new Attachment(1, 1, 3, 'a.png', 'uuid', 'image/png', 10);
        $this->assertTrue($this->permissions->can(Make::user(3), 'comments.manage', $comment));
        $this->assertFalse($this->permissions->can(Make::user(5), 'comments.manage', $comment));
        $this->assertTrue($this->permissions->can(Make::user(1, User::ROLE_ADMIN), 'comments.manage', $comment));
        $this->assertFalse($this->permissions->can(Make::user(5), 'attachments.delete', $file));
    }
}
