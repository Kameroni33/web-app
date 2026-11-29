<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A budget line. Archived rather than deleted, so old expenses keep it.
 */
#[Fillable(['name', 'position', 'archived_at'])]
class MoneyCategory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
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
     * @return HasMany<MoneyExpenseSplit, $this>
     */
    public function splits(): HasMany
    {
        return $this->hasMany(MoneyExpenseSplit::class, 'category_id');
    }

    /**
     * @return HasMany<MoneyRecurringItem, $this>
     */
    public function recurringItems(): HasMany
    {
        return $this->hasMany(MoneyRecurringItem::class, 'category_id');
    }

    /**
     * Whether any expense or bill points at it; such a category can only be archived.
     */
    public function isInUse(): bool
    {
        return $this->splits()->exists() || $this->recurringItems()->exists();
    }

    /**
     * @param  Builder<MoneyCategory>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
