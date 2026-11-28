<?php

namespace App\Models;

use App\Casts\Base64Image;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo of an expense's receipt. $image is the raw bytes.
 */
#[Fillable(['mime_type', 'image'])]
class MoneyReceipt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['image' => Base64Image::class];
    }

    /**
     * @return BelongsTo<MoneyExpense, $this>
     */
    public function expense(): BelongsTo
    {
        return $this->belongsTo(MoneyExpense::class, 'expense_id');
    }
}
