<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The part of an expense that goes to one category, in the expense's currency.
 */
#[Fillable(['category_id', 'amount'])]
class MoneyExpenseSplit extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    /**
     * @return BelongsTo<MoneyExpense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(MoneyExpense::class, 'expense_id');
    }

    /**
     * @return BelongsTo<MoneyCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MoneyCategory::class, 'category_id');
    }
}
