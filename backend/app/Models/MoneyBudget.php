<?php

namespace App\Models;

use App\Enums\BudgetPeriod;
use App\Money\Period;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * How a space splits its money: the period length and an amount per category.
 *
 * @property CarbonImmutable $anchor_on
 */
#[Fillable(['period', 'anchor_on'])]
class MoneyBudget extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => BudgetPeriod::class,
            'anchor_on' => 'immutable_date',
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
     * @return HasMany<MoneyAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(MoneyAllocation::class, 'budget_id');
    }

    public function periodContaining(CarbonInterface $date): Period
    {
        return Period::containing($this->period, $this->anchor_on, $date);
    }
}
