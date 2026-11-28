<?php

namespace App\Http\Requests\Money;

use App\Enums\Frequency;
use App\Enums\RecurringDirection;
use App\Models\MoneySpace;
use App\Money\ExchangeRates;
use App\Money\Schedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding or editing income or a bill. On update every field is optional.
 */
class StoreRecurringItemRequest extends FormRequest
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
        $required = $this->isMethod('post') ? 'required' : 'sometimes';
        /** @var MoneySpace $space */
        $space = $this->route('space');

        return [
            'direction' => [$required, Rule::enum(RecurringDirection::class)],
            'name' => [$required, 'string', 'max:100'],
            'amount' => [$required, 'integer', 'min:0', 'max:100000000000'],
            'currency' => [$required, Rule::in(ExchangeRates::CURRENCIES)],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('money_categories', 'id')->where('space_id', $space->id)],
            'account_id' => ['sometimes', 'nullable', 'integer', Rule::exists('money_accounts', 'id')->where('space_id', $space->id)],
            'is_estimate' => ['sometimes', 'boolean'],
            'schedule' => [$required, 'array'],
            'schedule.frequency' => ['required_with:schedule', Rule::enum(Frequency::class)],
            'schedule.first_on' => ['nullable', 'date_format:Y-m-d'],
            'schedule.rule' => ['nullable', Rule::in(Schedule::RULES)],
            'schedule.days' => ['nullable', 'array', 'max:2', 'required_if:schedule.frequency,semimonthly'],
            'schedule.days.*' => ['integer', 'between:1,31'],
            'starts_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'ends_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['schedule.days' => 'days of the month', 'schedule.first_on' => 'first date'];
    }

    /**
     * The validated fields with the schedule normalised.
     *
     * @return array<string, mixed>
     */
    public function item(): array
    {
        $data = $this->validated();
        if (isset($data['schedule'])) {
            $data['schedule'] = Schedule::fromArray($data['schedule'])->toArray();
        }

        return $data;
    }
}
