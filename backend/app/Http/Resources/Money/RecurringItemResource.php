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
            'position' => $this->position,
            'schedule' => $this->scheduleObject()->toArray(),
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'next_on' => $next?->toDateString(),
            'changes' => $this->whenLoaded('occurrences', fn () => $this->occurrences
                ->filter(fn ($o) => $o->due_on->gte($today->subMonths(3)))
                ->sortBy('due_on')
                ->map(fn ($o) => ['due_on' => $o->due_on->toDateString(), 'amount' => $o->amount, 'skipped' => $o->skipped])
                ->values()),
            'dates' => $this->whenLoaded('occurrences', fn () => $this->nearbyDates($today)),
        ];
    }

    /**
     * The latest past date (within 45 days, so a bill that just came in can
     * be confirmed) and the next four, each with any change applied.
     *
     * @return list<array{due_on: string, amount: int|null, skipped: bool}>
     */
    private function nearbyDates(CarbonImmutable $today): array
    {
        $dates = $this->datesBetween($today->subDays(45), $today->addYear());
        $past = array_filter($dates, fn ($d) => $d->lt($today));
        $future = array_filter($dates, fn ($d) => $d->gte($today));
        $chosen = [...array_slice($past, -1), ...array_slice($future, 0, 4)];
        $changes = $this->occurrences->keyBy(fn ($o) => $o->due_on->toDateString());

        return array_map(function ($date) use ($changes) {
            $change = $changes->get($date->toDateString());

            return ['due_on' => $date->toDateString(), 'amount' => $change?->amount, 'skipped' => (bool) $change?->skipped];
        }, array_values($chosen));
    }
}
