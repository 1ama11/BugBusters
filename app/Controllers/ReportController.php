<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/**
 * Reports & Analytics (Yahia Hazem Ibrahim): UR-9, FR-9.1 to FR-9.7.
 * All numbers are computed in SQL (ReportService / PdoReportRepository); the page only draws them.
 */
final class ReportController extends Controller
{
    public function index(): void
    {
        $this->render('reports/index', [
            'title'  => 'Reports',
            'pageId' => 'reports',
            'report' => $this->app->reports()->reportData(),
        ]);
    }
}
