<?php

namespace App\Http\Controllers\Money;

use App\Enums\BudgetPeriod;
use App\Http\Controllers\Controller;
use App\Models\MoneyBudget;
use App\Models\MoneySpace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The period length and the amount allocated by hand to each category.
 */
class BudgetController extends Controller
{
    public function show(MoneySpace $space): JsonResponse
    {
        return response()->json(['data' => $this->present($space->budget()->with('allocations')->firstOrFail())]);
    }

    /**
     * Allocations listed replace the old ones; a category left out gets nothing.
     */
    public function update(Request $request, MoneySpace $space): JsonResponse
    {
        $data = $request->validate([
            'period' => ['sometimes', Rule::enum(BudgetPeriod::class)],
            'anchor_on' => ['sometimes', 'date_format:Y-m-d'],
            'allocations' => ['sometimes', 'array'],
            'allocations.*.category_id' => ['required', 'integer', 'distinct', Rule::exists('money_categories', 'id')->where('space_id', $space->id)],
            'allocations.*.amount' => ['required', 'integer', 'min:0', 'max:100000000000'],
        ]);

        $budget = $space->budget()->firstOrFail();
        DB::transaction(function () use ($budget, $data) {
            $budget->update(collect($data)->only(['period', 'anchor_on'])->all());
            if (isset($data['allocations'])) {
                $budget->allocations()->delete();
                $budget->allocations()->createMany(
                    collect($data['allocations'])->filter(fn ($a) => $a['amount'] > 0)->values()->all(),
                );
            }
        });

        return response()->json(['data' => $this->present($budget->load('allocations'))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(MoneyBudget $budget): array
    {
        return [
            'period' => $budget->period->value,
            'anchor_on' => $budget->anchor_on->toDateString(),
            'allocations' => $budget->allocations->map(fn ($a) => ['category_id' => $a->category_id, 'amount' => $a->amount])->values(),
        ];
    }
}
