<?php

namespace App\Money;

use App\Enums\BudgetPeriod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * One budget period: start and end dates, both included.
 *
 * Weekly, every-2-weeks and every-4-weeks periods line up with the anchor date (usually a
 * payday). Monthly periods start on the anchor's day of the month (clamped).
 * Twice-a-month periods run 1st-14th and 15th-end of month.
 */
final readonly class Period
{
    public function __construct(
        public BudgetPeriod $type,
        public CarbonImmutable $anchor,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    public static function containing(BudgetPeriod $type, CarbonInterface $anchor, CarbonInterface $date): self
    {
        $anchor = CarbonImmutable::instance($anchor)->startOfDay();
        $date = CarbonImmutable::instance($date)->startOfDay();

        [$start, $end] = match ($type) {
            BudgetPeriod::Weekly => self::everyDays(7, $anchor, $date),
            BudgetPeriod::Biweekly => self::everyDays(14, $anchor, $date),
            BudgetPeriod::FourWeekly => self::everyDays(28, $anchor, $date),
            BudgetPeriod::Semimonthly => $date->day < 15
                ? [$date->startOfMonth(), $date->day(14)]
                : [$date->day(15), $date->endOfMonth()->startOfDay()],
            BudgetPeriod::Monthly => self::monthly($anchor->day, $date),
        };

        return new self($type, $anchor, $start, $end);
    }

    public function next(): self
    {
        return self::containing($this->type, $this->anchor, $this->end->addDay());
    }

    public function previous(): self
    {
        return self::containing($this->type, $this->anchor, $this->start->subDay());
    }

    public function contains(CarbonInterface $date): bool
    {
        return CarbonImmutable::instance($date)->startOfDay()->betweenIncluded($this->start, $this->end);
    }

    /**
     * @return array{type: string, start: string, end: string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'start' => $this->start->toDateString(),
            'end' => $this->end->toDateString(),
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function everyDays(int $step, CarbonImmutable $anchor, CarbonImmutable $date): array
    {
        $days = (int) $anchor->diffInDays($date, false);
        $index = intdiv($days, $step) - ($days < 0 && $days % $step !== 0 ? 1 : 0);
        $start = $anchor->addDays($index * $step);

        return [$start, $start->addDays($step - 1)];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private static function monthly(int $day, CarbonImmutable $date): array
    {
        $startIn = fn (CarbonImmutable $month) => $month->day(min($day, $month->daysInMonth));

        $start = $startIn($date->startOfMonth());
        if ($start->gt($date)) {
            $start = $startIn($date->startOfMonth()->subMonthNoOverflow());
        }

        return [$start, $startIn($start->startOfMonth()->addMonthNoOverflow())->subDay()];
    }
}
