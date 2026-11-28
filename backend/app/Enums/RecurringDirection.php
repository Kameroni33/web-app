<?php

namespace App\Enums;

/**
 * Whether a recurring item brings money in or sends it out.
 */
enum RecurringDirection: string
{
    case Income = 'income';
    case Expense = 'expense';
}
