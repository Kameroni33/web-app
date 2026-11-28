<?php

namespace App\Models;

use App\Enums\RecurringDirection;
use App\Money\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Income or a bill that repeats on a schedule.
 *
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 */
#[Fillable(['direction', 'name', 'amount', 'currency', 'category_id', 'account_id', 'is_estimate', 'schedule', 'starts_on', 'ends_on', 'position'])]
class MoneyRecurringItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => RecurringDirection::class,
            'amount' => 'integer',
            'is_estimate' => 'boolean',
            'schedule' => 'array',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<MoneySpace, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(MoneySpace::class, 'space_id');
    }

    /**
     * @return BelongsTo<MoneyCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MoneyCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<MoneyAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MoneyAccount::class, 'account_id');
    }

    /**
     * @return HasMany<MoneyOccurrence, $this>
     */
    public function occurrences(): HasMany
    {
        return $this->hasMany(MoneyOccurrence::class, 'recurring_item_id');
    }

    public function scheduleObject(): Schedule
    {
        return Schedule::fromArray($this->schedule);
    }

    /**
     * Whether the item is running at any point from $start to $end.
     */
    public function activeBetween(CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return ($this->starts_on === null || $this->starts_on->lte($end))
            && ($this->ends_on === null || $this->ends_on->gte($start));
    }

    /**
     * Its scheduled dates from $from to $to, inside its start and end dates.
     *
     * @return list<CarbonImmutable>
     */
    public function datesBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($this->starts_on !== null && $this->starts_on->gt($from)) {
            $from = $this->starts_on;
        }
        if ($this->ends_on !== null && $this->ends_on->lt($to)) {
            $to = $this->ends_on;
        }

        return $this->scheduleObject()->between($from, $to);
    }
}
