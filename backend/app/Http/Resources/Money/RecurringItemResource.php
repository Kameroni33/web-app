<?php

namespace App\Http\Resources\Money;

use App\Models\MoneyRecurringItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MoneyRecurringItem
 */
class RecurringItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = CarbonImmutable::today();
        $next = $this->datesBetween($today, $today->addYears(2))[0] ?? null;

        return [
            'id' => $this->id,
            'direction' => $this->direction->value,
            'name' => $this->name,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'category_id' => $this->category_id,
            'account_id' => $this->account_id,
            'is_estimate' => $this->is_estimate,
            'schedule' => $this->scheduleObject()->toArray(),
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'next_on' => $next?->toDateString(),
            'changes' => $this->whenLoaded('occurrences', fn () => $this->occurrences
                ->filter(fn ($o) => $o->due_on->gte($today->subMonths(3)))
                ->sortBy('due_on')
                ->map(fn ($o) => ['due_on' => $o->due_on->toDateString(), 'amount' => $o->amount, 'skipped' => $o->skipped])
                ->values()),
        ];
    }
}
