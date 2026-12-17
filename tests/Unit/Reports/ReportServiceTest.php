<?php

declare(strict_types=1);

namespace Tests\Unit\Reports;

use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Services\ReportService;
use PHPUnit\Framework\TestCase;

/** Report statistics (FR-9.1 to FR-9.6, FR-2.2). Owner: Yahia. */
final class ReportServiceTest extends TestCase
{
    /** A report repository that returns fixed numbers, as if they came from SQL. */
    private function service(array $byStatus = [], array $hours = [], array $bySeverity = [], array $byProject = [], array $trend = []): ReportService
    {
        $repo = $this->createStub(ReportRepositoryInterface::class);
        $repo->method('countByStatus')->willReturn($byStatus);
        $repo->method('resolutionHours')->willReturn($hours);
        $repo->method('countBySeverity')->willReturn($bySeverity);
        $repo->method('byProject')->willReturn($byProject);
        $repo->method('byAssignee')->willReturn([]);
        $repo->method('monthlyTrend')->willReturn($trend);
        $repo->method('countCriticalOpen')->willReturn(2);
        $repo->method('countReportedSince')->willReturn(1);
        return new ReportService($repo);
    }

    public function testAverageResolutionTimeInDaysWithOneDecimal(): void
    {
        $this->assertSame(1.5, $this->service(hours: [24, 48])->averageResolutionDays());
        $this->assertNull($this->service()->averageResolutionDays(), 'no resolved bug yet');
    }

    public function testResolutionRateCountsResolvedAndClosed(): void
    {
        $data = $this->service(['Open' => 6, 'In Progress' => 4, 'Resolved' => 3, 'Closed' => 1])->reportData();
        $this->assertSame(29, $data['resolution_rate']); // 4 of 14
        $this->assertSame(4, $data['resolved_count']);
        $this->assertSame(14, $data['total']);
    }

    public function testSeverityIsOrderedAndZeroFilled(): void
    {
        $data = $this->service(bySeverity: ['Critical' => 2, 'Low' => 1])->reportData();
        $this->assertSame(['Low' => 1, 'Medium' => 0, 'High' => 0, 'Critical' => 2], $data['by_severity']);
    }

    public function testProjectPercentDone(): void
    {
        $data = $this->service(byProject: [['id' => 1, 'name' => 'CP', 'total' => 4, 'open' => 3, 'critical_open' => 0, 'done' => 1],
                                           ['id' => 2, 'name' => 'Empty', 'total' => 0, 'open' => 0, 'critical_open' => 0, 'done' => 0]])->reportData();
        $this->assertSame([25, 0], array_column($data['by_project'], 'percent_done'));
    }

    public function testTrendHasSixMonthsEndingThisMonth(): void
    {
        $thisMonth = date('Y-m');
        $trend = $this->service(trend: [$thisMonth => ['reported' => 3, 'resolved' => 1]])->reportData()['trend'];
        $this->assertCount(6, $trend);
        $this->assertSame(date('M Y'), $trend[5]['label']);
        $this->assertSame([3, 1], [$trend[5]['reported'], $trend[5]['resolved']]);
        $this->assertSame(0, $trend[0]['reported']);
    }
}
