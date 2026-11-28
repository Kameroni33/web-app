<?php

namespace App\Money;

use App\Enums\Frequency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * When a recurring item happens. Stored as JSON on the item:
 *
 *   frequency  weekly | biweekly | fourweekly | semimonthly | monthly | quarterly | semiannual | yearly
 *   first_on   the first date (Y-m-d), or null when the dates aren't known
 *   rule       monthly and longer: day | last_day | nth_weekday | last_weekday
 *   days       semimonthly: two days of the month, e.g. [1, 15] (31 = last day)
 *
 * Weekly, every-2-weeks and every-4-weeks repeat from first_on. Monthly and longer repeat
 * every N months from first_on's month, on the day the rule picks. "day"
 * clamps, so the 31st falls on the last day of shorter months.
 */
final readonly class Schedule
{
    public const RULES = ['day', 'last_day', 'nth_weekday', 'last_weekday'];

    /**
     * @param  list<int>  $days
     */
    public function __construct(
        public Frequency $frequency,
        public ?CarbonImmutable $firstOn = null,
        public string $rule = 'day',
        public array $days = [],
    ) {}

    /**
     * @param  array{frequency: string, first_on?: string|null, rule?: string|null, days?: list<int>|null}  $data
     */
    public static function fromArray(array $data): self
    {
        $firstOn = $data['first_on'] ?? null;

        return new self(
            Frequency::from($data['frequency']),
            $firstOn ? CarbonImmutable::parse($firstOn)->startOfDay() : null,
            $data['rule'] ?? 'day',
            array_values(array_map('intval', $data['days'] ?? [])),
        );
    }

    /**
     * @return array{frequency: string, first_on: string|null, rule: string, days: list<int>}
     */
    public function toArray(): array
    {
        return [
            'frequency' => $this->frequency->value,
            'first_on' => $this->firstOn?->toDateString(),
            'rule' => $this->rule,
            'days' => $this->days,
        ];
    }

    /**
     * Whether any dates can be worked out at all.
     */
    public function hasDates(): bool
    {
        return $this->frequency === Frequency::Semimonthly
            ? count($this->days) > 0
            : $this->firstOn !== null;
    }

    /**
     * Every date from $from to $to, both included, in order.
     *
     * @return list<CarbonImmutable>
     */
    public function between(CarbonInterface $from, CarbonInterface $to): array
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = CarbonImmutable::instance($to)->startOfDay();
        if (! $this->hasDates() || $to->lt($from)) {
            return [];
        }

        $dates = match ($this->frequency) {
            Frequency::Weekly => $this->everyDays(7, $from, $to),
            Frequency::Biweekly => $this->everyDays(14, $from, $to),
            Frequency::FourWeekly => $this->everyDays(28, $from, $to),
            Frequency::Semimonthly => $this->twiceMonthly($from, $to),
            default => $this->everyMonths($this->frequency->months(), $from, $to),
        };

        return array_values(array_filter(
            $dates,
            fn (CarbonImmutable $date) => $date->betweenIncluded($from, $to)
                && ($this->firstOn === null || $date->gte($this->firstOn)),
        ));
    }

    /**
     * The first date on or after $date, within roughly two years.
     */
    public function nextOnOrAfter(CarbonInterface $date): ?CarbonImmutable
    {
        return $this->between($date, CarbonImmutable::instance($date)->addYears(2))[0] ?? null;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function everyDays(int $step, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $first = $this->firstOn;
        $skip = $from->gt($first) ? intdiv((int) $first->diffInDays($from), $step) : 0;

        $dates = [];
        for ($date = $first->addDays($skip * $step); $date->lte($to); $date = $date->addDays($step)) {
            $dates[] = $date;
        }

        return $dates;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function everyMonths(int $step, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $firstMonth = $this->firstOn->startOfMonth();
        $monthsToFrom = $from->gt($firstMonth) ? (int) $firstMonth->diffInMonths($from->startOfMonth()) : 0;
        // Start one step early so a clamped date at the end of a month isn't missed.
        $index = max(0, intdiv($monthsToFrom, $step) - 1);

        $dates = [];
        while (true) {
            $month = $firstMonth->addMonthsNoOverflow($index * $step);
            if ($month->gt($to)) {
                break;
            }
            $dates[] = $this->dayIn($month);
            $index++;
        }

        return $dates;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function twiceMonthly(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $dates = [];
        for ($month = $from->startOfMonth(); $month->lte($to); $month = $month->addMonthNoOverflow()) {
            foreach ($this->days as $day) {
                $dates[] = $month->day(min($day, $month->daysInMonth));
            }
        }
        sort($dates);

        return $dates;
    }

    /**
     * The rule's day within the month starting at $month.
     */
    private function dayIn(CarbonImmutable $month): CarbonImmutable
    {
        $first = $this->firstOn;

        return match ($this->rule) {
            'last_day' => $month->endOfMonth()->startOfDay(),
            'nth_weekday' => $this->nthWeekday($month, $first->dayOfWeek, intdiv($first->day - 1, 7) + 1),
            'last_weekday' => $this->lastWeekday($month, $first->dayOfWeek),
            default => $month->day(min($first->day, $month->daysInMonth)),
        };
    }

    /**
     * The nth (1-4, or 5 meaning the last) given weekday of the month.
     */
    private function nthWeekday(CarbonImmutable $month, int $weekday, int $nth): CarbonImmutable
    {
        if ($nth >= 5) {
            return $this->lastWeekday($month, $weekday);
        }
        $offset = ($weekday - $month->dayOfWeek + 7) % 7;

        return $month->addDays($offset + ($nth - 1) * 7);
    }

    private function lastWeekday(CarbonImmutable $month, int $weekday): CarbonImmutable
    {
        $last = $month->endOfMonth()->startOfDay();

        return $last->subDays(($last->dayOfWeek - $weekday + 7) % 7);
    }
}
