<?php

namespace Tests\Unit\Money;

use App\Enums\BudgetPeriod;
use App\Money\Period;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PeriodTest extends TestCase
{
    #[DataProvider('periods')]
    public function test_period_containing(BudgetPeriod $type, string $anchor, string $date, string $start, string $end): void
    {
        $period = Period::containing($type, CarbonImmutable::parse($anchor), CarbonImmutable::parse($date));

        $this->assertSame([$start, $end], [$period->start->toDateString(), $period->end->toDateString()]);
    }

    /**
     * @return array<string, array{BudgetPeriod, string, string, string, string}>
     */
    public static function periods(): array
    {
        return [
            'every 2 weeks, after the anchor' => [BudgetPeriod::Biweekly, '2026-11-06', '2026-11-28', '2026-11-20', '2026-12-03'],
            'every 2 weeks, on a start day' => [BudgetPeriod::Biweekly, '2026-11-06', '2026-11-20', '2026-11-20', '2026-12-03'],
            'every 2 weeks, before the anchor' => [BudgetPeriod::Biweekly, '2026-11-06', '2026-11-01', '2026-10-23', '2026-11-05'],
            'every 4 weeks' => [BudgetPeriod::FourWeekly, '2026-11-06', '2026-12-10', '2026-12-04', '2026-12-31'],
            'weekly' => [BudgetPeriod::Weekly, '2026-11-02', '2026-11-28', '2026-11-23', '2026-11-29'],
            'monthly from the 1st' => [BudgetPeriod::Monthly, '2026-01-01', '2026-11-28', '2026-11-01', '2026-11-30'],
            'monthly from the 15th, early in a month' => [BudgetPeriod::Monthly, '2026-01-15', '2026-12-03', '2026-11-15', '2026-12-14'],
            'monthly from the 31st clamps' => [BudgetPeriod::Monthly, '2026-01-31', '2026-02-28', '2026-02-28', '2026-03-30'],
            'twice a month, first half' => [BudgetPeriod::Semimonthly, '2026-01-01', '2026-11-03', '2026-11-01', '2026-11-14'],
            'twice a month, second half' => [BudgetPeriod::Semimonthly, '2026-01-01', '2026-11-28', '2026-11-15', '2026-11-30'],
        ];
    }

    public function test_next_and_previous(): void
    {
        $period = Period::containing(BudgetPeriod::Monthly, CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-12-10'));

        $this->assertSame('2027-01-01', $period->next()->start->toDateString());
        $this->assertSame('2026-11-01', $period->previous()->start->toDateString());
    }
}
