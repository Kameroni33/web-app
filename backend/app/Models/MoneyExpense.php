<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Money spent. Incomplete (no amount, description or category) until
 * someone fills it in from "look at later".
 *
 * @property CarbonImmutable $spent_on
 */
#[Fillable(['description', 'amount', 'currency', 'home_amount', 'spent_on', 'account_id', 'created_by_profile_id'])]
class MoneyExpense extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'amount' => 'integer',
            'home_amount' => 'integer',
            'spent_on' => 'immutable_date',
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
     * @return BelongsTo<MoneyAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MoneyAccount::class, 'account_id');
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'created_by_profile_id');
    }

    /**
     * @return HasMany<MoneyExpenseSplit, $this>
     */
    public function splits(): HasMany
    {
        return $this->hasMany(MoneyExpenseSplit::class, 'expense_id')->orderBy('id');
    }

    /**
     * @return HasOne<MoneyReceipt, $this>
     */
    public function receipt(): HasOne
    {
        return $this->hasOne(MoneyReceipt::class, 'expense_id');
    }

    /**
     * Missing something it needs before it counts in the budget.
     *
     * @param  Builder<MoneyExpense>  $query
     */
    public function scopeIncomplete(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('amount')
            ->orWhereNull('description')
            ->orWhereDoesntHave('splits'));
    }

    public function isComplete(): bool
    {
        return $this->amount !== null
            && filled($this->description)
            && $this->splits->isNotEmpty();
    }

    /**
     * Newest first.
     *
     * @param  Builder<MoneyExpense>  $query
     */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('spent_on')->orderByDesc('id');
    }
}
