<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
