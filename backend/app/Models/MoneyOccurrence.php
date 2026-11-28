<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A change to one date of a recurring item: the real amount, or skipped.
 * Dates nobody changed have no row.
 *
 * @property CarbonImmutable $due_on
 */
#[Fillable(['due_on', 'amount', 'skipped'])]
class MoneyOccurrence extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'immutable_date',
            'amount' => 'integer',
            'skipped' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<MoneyRecurringItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(MoneyRecurringItem::class, 'recurring_item_id');
    }
}
