<?php

namespace Tests\Unit\Money;

use App\Money\Schedule;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $schedule
     * @param  list<string>  $expected
     */
    #[DataProvider('schedules')]
    public function test_dates_between(array $schedule, string $from, string $to, array $expected): void
    {
        $dates = Schedule::fromArray($schedule)->between(CarbonImmutable::parse($from), CarbonImmutable::parse($to));

        $this->assertSame($expected, array_map(fn ($d) => $d->toDateString(), $dates));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string, list<string>}>
     */
    public static function schedules(): array
    {
        return [
            'every 2 weeks from a Friday' => [
                ['frequency' => 'biweekly', 'first_on' => '2026-11-06'],
                '2026-11-20', '2026-12-31',
                ['2026-11-20', '2026-12-04', '2026-12-18'],
            ],
            'every 4 weeks is 13 times a year, not monthly' => [
                ['frequency' => 'fourweekly', 'first_on' => '2026-11-27'],
                '2026-11-01', '2027-01-31',
                ['2026-11-27', '2026-12-25', '2027-01-22'],
            ],
            'weekly, starting after the range opens' => [
                ['frequency' => 'weekly', 'first_on' => '2026-12-10'],
                '2026-12-01', '2026-12-24',
                ['2026-12-10', '2026-12-17', '2026-12-24'],
            ],
            'monthly on the 31st clamps to the last day' => [
                ['frequency' => 'monthly', 'first_on' => '2026-01-31'],
                '2026-01-01', '2026-04-30',
                ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'],
            ],
            'monthly, last day' => [
                ['frequency' => 'monthly', 'first_on' => '2026-01-15', 'rule' => 'last_day'],
                '2026-02-01', '2026-03-31',
                ['2026-02-28', '2026-03-31'],
            ],
            'monthly, 2nd Tuesday' => [
                ['frequency' => 'monthly', 'first_on' => '2026-11-10', 'rule' => 'nth_weekday'],
                '2026-11-01', '2027-01-31',
                ['2026-11-10', '2026-12-08', '2027-01-12'],
            ],
            'monthly, last Friday' => [
                ['frequency' => 'monthly', 'first_on' => '2026-11-27', 'rule' => 'last_weekday'],
                '2026-12-01', '2027-01-31',
                ['2026-12-25', '2027-01-29'],
            ],
            'quarterly' => [
                ['frequency' => 'quarterly', 'first_on' => '2026-01-15'],
                '2026-03-01', '2027-01-31',
                ['2026-04-15', '2026-07-15', '2026-10-15', '2027-01-15'],
            ],
            'yearly, Feb 29 in a common year' => [
                ['frequency' => 'yearly', 'first_on' => '2028-02-29'],
                '2029-01-01', '2029-12-31',
                ['2029-02-28'],
            ],
            'twice a month, 15th and last day' => [
                ['frequency' => 'semimonthly', 'days' => [15, 31]],
                '2026-02-01', '2026-03-20',
                ['2026-02-15', '2026-02-28', '2026-03-15'],
            ],
            'nothing before the first date' => [
                ['frequency' => 'monthly', 'first_on' => '2026-12-01'],
                '2026-10-01', '2026-12-31',
                ['2026-12-01'],
            ],
            'unknown dates' => [
                ['frequency' => 'monthly', 'first_on' => null],
                '2026-01-01', '2026-12-31',
                [],
            ],
        ];
    }

    public function test_next_date(): void
    {
        $schedule = Schedule::fromArray(['frequency' => 'monthly', 'first_on' => '2026-01-01']);

        $this->assertSame('2026-12-01', $schedule->nextOnOrAfter(CarbonImmutable::parse('2026-11-28'))->toDateString());
        $this->assertSame('2026-12-01', $schedule->nextOnOrAfter(CarbonImmutable::parse('2026-12-01'))->toDateString());
    }
}
