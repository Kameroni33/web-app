<?php

namespace App\Enums;

/**
 * The length of one budget period.
 */
enum BudgetPeriod: string
{
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case FourWeekly = 'fourweekly';
    case Semimonthly = 'semimonthly';
    case Monthly = 'monthly';

    public function perYear(): int
    {
        return Frequency::from($this->value)->perYear();
    }
}
