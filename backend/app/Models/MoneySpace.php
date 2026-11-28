<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Where a person's money data lives. Shared by adding members; every
 * member can see and change everything in it.
 */
#[Fillable(['name', 'home_currency'])]
class MoneySpace extends Model
{
    /**
     * Categories a new space starts with: [name, rolls over].
     */
    public const DEFAULT_CATEGORIES = [
        ['Housing', true],
        ['Bills', true],
        ['Subscriptions', true],
        ['Groceries', true],
        ['Eating out', false],
        ['Transport', false],
        ['Shopping', false],
        ['Fun', false],
        ['Savings', true],
    ];

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'owner_profile_id');
    }

    /**
     * @return HasMany<MoneySpaceMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(MoneySpaceMember::class, 'space_id');
    }

    /**
     * @return HasMany<MoneyCategory, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(MoneyCategory::class, 'space_id');
    }

    /**
     * @return HasMany<MoneyAccount, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(MoneyAccount::class, 'space_id');
    }

    /**
     * @return HasMany<MoneyRecurringItem, $this>
     */
    public function recurringItems(): HasMany
    {
        return $this->hasMany(MoneyRecurringItem::class, 'space_id');
    }

    /**
     * @return HasMany<MoneyExpense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(MoneyExpense::class, 'space_id');
    }

    /**
     * @return HasOne<MoneyBudget, $this>
     */
    public function budget(): HasOne
    {
        return $this->hasOne(MoneyBudget::class, 'space_id');
    }

    public function hasMember(Profile $profile): bool
    {
        return $this->members()->where('profile_id', $profile->id)->exists();
    }
}
