<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

/**
 * Role-aware dashboard (UR-2.1, UR-2.2, UR-5.3, FR-2.1 to FR-2.5).
 * Owner: Yahia Hazem Ibrahim.
 */
final class DashboardController extends Controller
{
    private const LIST_LIMIT = 6;

    public function index(): void
    {
        $user = $this->user();
        $bugs = $this->app->bugs();

        // Developers work on bugs assigned to them (UR-5.3); the other roles follow the bugs they reported.
        if ($user->role === User::ROLE_DEVELOPER) {
            $myTitle = 'Assigned to me';
            $myBugs = $bugs->openAssignedTo($user->id, self::LIST_LIMIT);
            $myCount = $bugs->search(['assigned_to' => $user->id, 'open_only' => true], 'newest', 1, 1)['total'];
        } else {
            $myTitle = 'My open reports';
            $result = $bugs->search(['reported_by' => $user->id, 'open_only' => true], 'newest', 1, self::LIST_LIMIT);
            $myBugs = $result['items'];
            $myCount = $result['total'];
        }

        $this->render('dashboard/index', [
            'title'     => 'Dashboard',
            'pageId'    => 'dashboard',
            'stats'     => $this->app->reports()->dashboardStats(),
            'myTitle'   => $myTitle,
            'myBugs'    => $myBugs,
            'myCount'   => $myCount,
            'overdue'   => $bugs->overdue(self::LIST_LIMIT),
            'activity'  => $this->app->history()->recent(self::LIST_LIMIT),
            'canReport' => $this->can('bugs.report'),
        ]);
    }
}
