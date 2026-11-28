<?php

namespace App\Http\Resources\Money;

use App\Models\MoneyExpense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MoneyExpense
 */
class ExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'home_amount' => $this->home_amount,
            'spent_on' => $this->spent_on->toDateString(),
            'account_id' => $this->account_id,
            'splits' => $this->splits->map(fn ($s) => ['category_id' => $s->category_id, 'amount' => $s->amount])->values(),
            'has_receipt' => $this->receipt_exists ?? $this->receipt()->exists(),
            'complete' => $this->isComplete(),
            'created_by' => $this->createdBy?->only(['id', 'name']),
        ];
    }
}
