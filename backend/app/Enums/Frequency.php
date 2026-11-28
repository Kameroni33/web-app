<?php

namespace App\Enums;

/**
 * How often a recurring item repeats.
 */
enum Frequency: string
{
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case FourWeekly = 'fourweekly';
    case Semimonthly = 'semimonthly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Yearly = 'yearly';

    /**
     * Occurrences in a year, used to spread an amount evenly over budget periods.
     */
    public function perYear(): int
    {
        return match ($this) {
            self::Weekly => 52,
            self::Biweekly => 26,
            self::FourWeekly => 13,
            self::Semimonthly => 24,
            self::Monthly => 12,
            self::Quarterly => 4,
            self::Semiannual => 2,
            self::Yearly => 1,
        };
    }

    /**
     * Months between occurrences, for the calendar-month frequencies.
     */
    public function months(): ?int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Yearly => 12,
            default => null,
        };
    }
}
