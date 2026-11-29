<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Where money came from (Chequing, Mastercard, Cash). Only a label: the
 * app never tracks balances.
 */
#[Fillable(['name', 'position', 'archived_at'])]
class MoneyAccount extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<MoneySpace, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(MoneySpace::class, 'space_id');
    }

    /**
     * @return HasMany<MoneyExpense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(MoneyExpense::class, 'account_id');
    }

    /**
     * @return HasMany<MoneyRecurringItem, $this>
     */
    public function recurringItems(): HasMany
    {
        return $this->hasMany(MoneyRecurringItem::class, 'account_id');
    }

    /**
     * Whether any expense or bill points at it; such an account can only be archived.
     */
    public function isInUse(): bool
    {
        return $this->expenses()->exists() || $this->recurringItems()->exists();
    }
}
