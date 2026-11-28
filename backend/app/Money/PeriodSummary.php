<?php

namespace App\Money;

use App\Enums\RecurringDirection;
use App\Models\MoneyBudget;
use App\Models\MoneyCategory;
use App\Models\MoneyExpenseSplit;
use App\Models\MoneyRecurringItem;
use App\Models\MoneySpace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The budget for one period, against what happened in it. All amounts are
 * cents in the space's home currency.
 *
 * Each recurring bill sets aside its evened-out share every period
 * (amount × times a year ÷ periods a year) and counts as spent in full on
 * its due date. In a category that rolls over, what's left carries into the
 * next period, so the rolled-over balance is the reserve that pays the bill.
 */
class PeriodSummary
{
    /** Bucket for bills that have no category. */
    private const NONE = 0;

    /** Never look back further than this many periods for rollover. */
    private const MAX_ROLLOVER_PERIODS = 400;

    private MoneySpace $space;

    private MoneyBudget $budget;

    private CarbonImmutable $today;

    /** @var Collection<int, MoneyRecurringItem> */
    private Collection $items;

    /** @var array<int, int> item id => amount in home currency */
    private array $homeAmounts = [];

    /** @var list<array{date: CarbonImmutable, category_id: int, amount: int}> */
    private array $spending = [];

    public function __construct(private ExchangeRates $rates) {}

    /**
     * @return array<string, mixed>
     */
    public function for(MoneySpace $space, CarbonImmutable $date, CarbonImmutable $today): array
    {
        $this->space = $space;
        $this->budget = $space->budget()->with('allocations')->firstOrFail();
        $this->today = $today->startOfDay();
        $this->items = $space->recurringItems()->with('occurrences')->get();
        foreach ($this->items as $item) {
            $this->homeAmounts[$item->id] = $this->toHome($item->amount, $item->currency);
        }

        $period = $this->budget->periodContaining($date);
        $first = $this->firstRolloverPeriod($period);
        $this->loadSpending($first->start, $period->end);

        $categories = $space->categories()->ordered()->get();
        $carried = $this->carriedInto($period, $first, $categories);
        $stats = $this->stats($period);

        $rows = $categories
            ->map(fn (MoneyCategory $category) => $this->row($category->id, $category->name, $category->rollover, $category->archived_at !== null, $stats, $carried[$category->id] ?? 0))
            ->push($this->row(null, 'No category', false, false, $stats, 0))
            ->filter(fn (array $row) => ! $row['archived'] && $row['id'] !== null
                || array_sum([$row['budget'], $row['spent'], $row['upcoming'], $row['carried']]) !== 0)
            ->values();

        $income = $this->income($period);
        $budgeted = $rows->sum('budget');
        $unallocated = $income['planned'] - $budgeted;

        return [
            'period' => [
                ...$period->toArray(),
                'is_current' => $period->contains($this->today),
                'days_left' => $period->contains($this->today) ? (int) $this->today->diffInDays($period->end) + 1 : null,
            ],
            'currency' => $space->home_currency,
            'income' => $income,
            'categories' => $rows,
            'totals' => [
                'budgeted' => $budgeted,
                'unallocated' => $unallocated,
                'spent' => $rows->sum('spent'),
                'upcoming' => $rows->sum('upcoming'),
                'left' => $rows->sum('remaining') + $unallocated,
            ],
            'coming_up' => $this->comingUp(45, 10),
        ];
    }

    /**
     * Scheduled income and bills from today on, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    public function comingUp(int $days, int $limit): array
    {
        $to = $this->today->addDays($days);
        $list = [];
        foreach ($this->items as $item) {
            foreach ($this->occurrences($item, $this->today, $to) as $occurrence) {
                $list[] = [
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'direction' => $item->direction->value,
                    'due_on' => $occurrence['date']->toDateString(),
                    'amount' => $occurrence['amount'],
                    'currency' => $this->space->home_currency,
                    'is_estimate' => $item->is_estimate && ! $occurrence['confirmed'],
                ];
            }
        }
        usort($list, fn ($a, $b) => [$a['due_on'], $a['name']] <=> [$b['due_on'], $b['name']]);

        return array_slice($list, 0, $limit);
    }

    /**
     * @param  array<int, array<string, int>>  $stats
     * @return array<string, mixed>
     */
    private function row(?int $id, string $name, bool $rollover, bool $archived, array $stats, int $carried): array
    {
        $s = $stats[$id ?? self::NONE] ?? [];
        $allocated = $s['allocated'] ?? 0;
        $setAside = $s['set_aside'] ?? 0;
        $budget = $allocated + $setAside;
        $spent = ($s['expenses'] ?? 0) + ($s['bills_posted'] ?? 0);
        $upcoming = $s['bills_upcoming'] ?? 0;

        return [
            'id' => $id,
            'name' => $name,
            'rollover' => $rollover,
            'archived' => $archived,
            'allocated' => $allocated,
            'set_aside' => $setAside,
            'budget' => $budget,
            'carried' => $carried,
            'available' => $budget + $carried,
            'expenses' => $s['expenses'] ?? 0,
            'bills_posted' => $s['bills_posted'] ?? 0,
            'spent' => $spent,
            'upcoming' => $upcoming,
            'remaining' => $budget + $carried - $spent - $upcoming,
        ];
    }

    /**
     * Per category: allocated, set_aside, expenses, bills_posted, bills_upcoming.
     *
     * @return array<int, array<string, int>>
     */
    private function stats(Period $period): array
    {
        $stats = [];
        $add = function (int $category, string $key, int $amount) use (&$stats) {
            $stats[$category][$key] = ($stats[$category][$key] ?? 0) + $amount;
        };

        foreach ($this->budget->allocations as $allocation) {
            $add($allocation->category_id, 'allocated', $allocation->amount);
        }

        foreach ($this->items as $item) {
            if ($item->direction !== RecurringDirection::Expense) {
                continue;
            }
            $category = $item->category_id ?? self::NONE;
            if ($item->activeBetween($period->start, $period->end)) {
                $add($category, 'set_aside', $this->perPeriod($item));
            }
            foreach ($this->occurrences($item, $period->start, $period->end) as $occurrence) {
                $add($category, $occurrence['date']->lte($this->today) ? 'bills_posted' : 'bills_upcoming', $occurrence['amount']);
            }
        }

        foreach ($this->spending as $split) {
            if ($period->contains($split['date'])) {
                $add($split['category_id'], 'expenses', $split['amount']);
            }
        }

        return $stats;
    }

    /**
     * @return array{planned: int, scheduled: int, received: int, paydays: list<array<string, mixed>>}
     */
    private function income(Period $period): array
    {
        $planned = 0;
        $paydays = [];
        foreach ($this->items as $item) {
            if ($item->direction !== RecurringDirection::Income) {
                continue;
            }
            if ($item->activeBetween($period->start, $period->end)) {
                $planned += $this->perPeriod($item);
            }
            foreach ($this->occurrences($item, $period->start, $period->end) as $occurrence) {
                $paydays[] = [
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'due_on' => $occurrence['date']->toDateString(),
                    'amount' => $occurrence['amount'],
                    'received' => $occurrence['date']->lte($this->today),
                ];
            }
        }
        usort($paydays, fn ($a, $b) => $a['due_on'] <=> $b['due_on']);

        return [
            'planned' => $planned,
            'scheduled' => array_sum(array_column($paydays, 'amount')),
            'received' => array_sum(array_map(fn ($p) => $p['received'] ? $p['amount'] : 0, $paydays)),
            'paydays' => $paydays,
        ];
    }

    /**
     * What each rolling-over category carries into $period from every
     * period since the budget started.
     *
     * @param  Collection<int, MoneyCategory>  $categories
     * @return array<int, int>
     */
    private function carriedInto(Period $period, Period $first, Collection $categories): array
    {
        $rolling = $categories->where('rollover', true)->pluck('id')->all();
        if ($rolling === []) {
            return [];
        }
        $carried = $this->startingReserves($first, $rolling);

        for ($p = $first; $p->start->lt($period->start); $p = $p->next()) {
            $stats = $this->stats($p);
            foreach ($rolling as $id) {
                $s = $stats[$id] ?? [];
                $carried[$id] += ($s['allocated'] ?? 0) + ($s['set_aside'] ?? 0)
                    - ($s['expenses'] ?? 0) - ($s['bills_posted'] ?? 0) - ($s['bills_upcoming'] ?? 0);
            }
        }

        return $carried;
    }

    /**
     * What each rolling-over category already has put aside when the budget
     * starts. The app assumes money has been set aside for each bill since
     * its last due date, so a bill due soon after starting isn't a shortfall:
     * rent due 11 days into a 30-day cycle starts with about 2/3 of it saved.
     *
     * @param  list<int>  $rolling
     * @return array<int, int>
     */
    private function startingReserves(Period $first, array $rolling): array
    {
        $reserves = array_fill_keys($rolling, 0);
        foreach ($this->items as $item) {
            if ($item->direction !== RecurringDirection::Expense
                || ! in_array($item->category_id, $rolling, true)
                || ($item->starts_on !== null && $item->starts_on->gt($first->start))) {
                continue;
            }
            $next = $item->datesBetween($first->start, $first->start->addYears(2))[0] ?? null;
            if ($next === null) {
                continue;
            }
            $cycleDays = 365.25 / $item->scheduleObject()->frequency->perYear();
            $saved = max(0.0, min(1.0, 1 - $first->start->diffInDays($next) / $cycleDays));
            $reserves[$item->category_id] += (int) round($this->homeAmounts[$item->id] * $saved);
        }

        return $reserves;
    }

    /**
     * Rollover starts with the period the budget was created in.
     */
    private function firstRolloverPeriod(Period $period): Period
    {
        $first = $this->budget->periodContaining(CarbonImmutable::instance($this->budget->created_at));
        if ($first->start->gt($period->start)) {
            return $period;
        }

        $earliest = $period;
        for ($i = 0; $i < self::MAX_ROLLOVER_PERIODS && $earliest->start->gt($first->start); $i++) {
            $earliest = $earliest->previous();
        }

        return $earliest;
    }

    /**
     * Expense splits in home currency, for complete expenses only.
     */
    private function loadSpending(CarbonImmutable $from, CarbonImmutable $to): void
    {
        $this->spending = MoneyExpenseSplit::query()
            ->join('money_expenses', 'money_expenses.id', '=', 'money_expense_splits.expense_id')
            ->where('money_expenses.space_id', $this->space->id)
            ->whereNotNull('money_expenses.amount')
            ->whereBetween('money_expenses.spent_on', [$from->toDateString(), $to->toDateString()])
            ->get([
                'money_expense_splits.category_id',
                'money_expense_splits.amount as split_amount',
                'money_expenses.amount as expense_amount',
                'money_expenses.home_amount',
                'money_expenses.currency',
                'money_expenses.spent_on',
            ])
            ->map(function ($row) {
                $date = CarbonImmutable::parse($row->spent_on);
                $amount = (int) $row->split_amount;
                $home = match (true) {
                    $row->home_amount !== null && (int) $row->expense_amount !== 0 => (int) round($amount * $row->home_amount / $row->expense_amount),
                    default => $this->rates->convert($amount, $row->currency, $this->space->home_currency, $date) ?? $amount,
                };

                return ['date' => $date, 'category_id' => (int) $row->category_id, 'amount' => $home];
            })
            ->all();
    }

    /**
     * An item's evened-out share of one budget period.
     */
    private function perPeriod(MoneyRecurringItem $item): int
    {
        $timesAYear = $item->scheduleObject()->frequency->perYear();

        return (int) round($this->homeAmounts[$item->id] * $timesAYear / $this->budget->period->perYear());
    }

    /**
     * The item's dates from $from to $to with any changes applied; skipped dates left out.
     *
     * @return list<array{date: CarbonImmutable, amount: int, confirmed: bool}>
     */
    private function occurrences(MoneyRecurringItem $item, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $changes = $item->occurrences->keyBy(fn ($o) => $o->due_on->toDateString());
        $list = [];
        foreach ($item->datesBetween($from, $to) as $date) {
            $change = $changes->get($date->toDateString());
            if ($change?->skipped) {
                continue;
            }
            $list[] = [
                'date' => $date,
                'amount' => $change?->amount !== null
                    ? $this->toHome($change->amount, $item->currency)
                    : $this->homeAmounts[$item->id],
                'confirmed' => $change?->amount !== null,
            ];
        }

        return $list;
    }

    private function toHome(int $cents, string $currency): int
    {
        return $this->rates->convert($cents, $currency, $this->space->home_currency, $this->today) ?? $cents;
    }
}
