<?php

declare(strict_types=1);

namespace Tests\Unit\BugDetails;

use App\Models\User;
use App\Services\BugWorkflow;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Status workflow (Table 10, FR-6.1, FR-6.3). Owner: Abdelrahman. */
final class BugWorkflowTest extends TestCase
{
    /** @return array<string, array{string, string, string, bool}> from, to, role, allowed */
    public static function transitions(): array
    {
        return [
            'Open -> In Progress (dev)'       => ['Open', 'In Progress', User::ROLE_DEVELOPER, true],
            'In Progress -> Resolved (dev)'   => ['In Progress', 'Resolved', User::ROLE_DEVELOPER, true],
            'Resolved -> Closed (tester)'     => ['Resolved', 'Closed', User::ROLE_TESTER, true],
            'Resolved -> Closed (dev)'        => ['Resolved', 'Closed', User::ROLE_DEVELOPER, false],
            'Open -> Closed (dev)'            => ['Open', 'Closed', User::ROLE_DEVELOPER, false],
            'Closed -> Reopened (tester)'     => ['Closed', 'Reopened', User::ROLE_TESTER, true],
            'Reopened -> In Progress (dev)'   => ['Reopened', 'In Progress', User::ROLE_DEVELOPER, true],
            'Open -> Reopened (admin)'        => ['Open', 'Reopened', User::ROLE_ADMIN, false],
            'Closed -> Open (admin)'          => ['Closed', 'Open', User::ROLE_ADMIN, false],
            'In Progress -> Closed (pm)'      => ['In Progress', 'Closed', User::ROLE_PM, false],
            'Open -> Open (same status)'      => ['Open', 'Open', User::ROLE_ADMIN, false],
        ];
    }

    #[DataProvider('transitions')]
    public function testTransitions(string $from, string $to, string $role, bool $allowed): void
    {
        $this->assertSame($allowed, (new BugWorkflow())->canTransition($from, $to, $role));
    }

    public function testDevelopersNeverSeeClose(): void
    {
        $workflow = new BugWorkflow();
        $this->assertSame(['In Progress', 'Resolved'], $workflow->allowedTransitions('Open', User::ROLE_DEVELOPER));
        $this->assertSame(['In Progress', 'Resolved', 'Closed'], $workflow->allowedTransitions('Open', User::ROLE_TESTER));
    }

    public function testOnlyReopeningNeedsANote(): void
    {
        $workflow = new BugWorkflow();
        $this->assertTrue($workflow->requiresNote('Reopened'));
        $this->assertFalse($workflow->requiresNote('Resolved'));
    }
}
