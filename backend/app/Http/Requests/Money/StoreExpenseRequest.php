<?php

namespace App\Http\Requests\Money;

use App\Models\MoneySpace;
use App\Money\ExchangeRates;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Logging or fixing an expense. Everything is optional, so a receipt can be
 * captured now and filled in later. A split across several categories
 * must add up to the total.
 */
class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var MoneySpace $space */
        $space = $this->route('space');

        return [
            'description' => ['sometimes', 'nullable', 'string', 'max:200'],
            'amount' => ['sometimes', 'nullable', 'integer', 'between:-100000000000,100000000000'],
            'currency' => ['sometimes', Rule::in(ExchangeRates::CURRENCIES)],
            'spent_on' => ['sometimes', 'date_format:Y-m-d'],
            'account_id' => ['sometimes', 'nullable', 'integer', Rule::exists('money_accounts', 'id')->where('space_id', $space->id)],
            'splits' => ['sometimes', 'array', 'max:10'],
            'splits.*.category_id' => ['required', 'integer', 'distinct', Rule::exists('money_categories', 'id')->where('space_id', $space->id)],
            'splits.*.amount' => ['nullable', 'integer', 'between:-100000000000,100000000000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $splits = $this->input('splits', []);
            if (! is_array($splits) || count($splits) < 2 || $validator->errors()->isNotEmpty()) {
                return;
            }
            $amount = $this->has('amount') ? $this->input('amount') : $this->route('expense')?->amount;
            if ($amount === null) {
                $validator->errors()->add('splits', 'Enter the total before splitting it.');
            } elseif (array_sum(array_map(fn ($s) => (int) ($s['amount'] ?? 0), $splits)) !== (int) $amount) {
                $validator->errors()->add('splits', 'The split amounts need to add up to the total.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['splits.*.category_id' => 'category'];
    }
}
