<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A budget line. Archived rather than deleted, so old expenses keep it.
 */
#[Fillable(['name', 'rollover', 'position', 'archived_at'])]
class MoneyCategory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rollover' => 'boolean',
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
     * @param  Builder<MoneyCategory>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
