<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Bank of Canada's daily rate: one unit of $currency in Canadian dollars.
 *
 * @property CarbonImmutable $rate_on
 */
#[Fillable(['currency', 'rate_on', 'rate_to_cad'])]
class MoneyExchangeRate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_on' => 'immutable_date',
            'rate_to_cad' => 'float',
        ];
    }
}
