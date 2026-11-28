<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Requests\Money\StoreRecurringItemRequest;
use App\Http\Resources\Money\RecurringItemResource;
use App\Models\MoneyRecurringItem;
use App\Models\MoneySpace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Income and bills, plus changes to single dates (the real amount of an
 * estimated bill, or skipping one).
 */
class RecurringItemController extends Controller
{
    public function index(MoneySpace $space): AnonymousResourceCollection
    {
        return RecurringItemResource::collection(
            $space->recurringItems()->with('occurrences')->orderBy('position')->orderBy('id')->get(),
        );
    }

    /**
     * New items go to the bottom of the hand-picked order.
     */
    public function store(StoreRecurringItemRequest $request, MoneySpace $space): RecurringItemResource
    {
        $item = $space->recurringItems()->create([
            ...$request->item(),
            'position' => ($space->recurringItems()->max('position') ?? -1) + 1,
        ]);

        return new RecurringItemResource($item->refresh()->load('occurrences'));
    }

    /**
     * Save a hand-picked order: the ids from top to bottom.
     */
    public function order(Request $request, MoneySpace $space): Response
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct', Rule::exists('money_recurring_items', 'id')->where('space_id', $space->id)],
        ]);

        DB::transaction(function () use ($data, $space) {
            foreach ($data['ids'] as $position => $id) {
                $space->recurringItems()->whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->noContent();
    }

    public function update(StoreRecurringItemRequest $request, MoneySpace $space, MoneyRecurringItem $recurringItem): RecurringItemResource
    {
        $recurringItem->update($request->item());

        return new RecurringItemResource($recurringItem->load('occurrences'));
    }

    public function destroy(MoneySpace $space, MoneyRecurringItem $recurringItem): Response
    {
        $recurringItem->delete();

        return response()->noContent();
    }

    /**
     * Change one date: a real amount, or skip it. Both empty puts it back.
     */
    public function updateOccurrence(Request $request, MoneySpace $space, MoneyRecurringItem $recurringItem, string $date): RecurringItemResource
    {
        $data = $request->validate([
            'amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'skipped' => ['sometimes', 'boolean'],
        ]);
        $dueOn = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        abort_unless($dueOn !== null && $dueOn->toDateString() === $date, 404);
        abort_unless(in_array($date, array_map(fn ($d) => $d->toDateString(), $recurringItem->datesBetween($dueOn, $dueOn)), true), 422, 'That isn’t one of its dates.');

        $amount = $data['amount'] ?? null;
        $skipped = (bool) ($data['skipped'] ?? false);
        if ($amount === null && ! $skipped) {
            $recurringItem->occurrences()->whereDate('due_on', $date)->delete();
        } else {
            $recurringItem->occurrences()->updateOrCreate(['due_on' => $date], ['amount' => $amount, 'skipped' => $skipped]);
        }

        return new RecurringItemResource($recurringItem->load('occurrences'));
    }
}
