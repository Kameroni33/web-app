<?php

namespace App\Http\Controllers\Money;

use App\Auth\ActiveProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Money\StoreExpenseRequest;
use App\Http\Resources\Money\ExpenseResource;
use App\Models\MoneyExpense;
use App\Models\MoneySpace;
use App\Money\ExchangeRates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Expense history, quick entry and fixing mistakes.
 */
class ExpenseController extends Controller
{
    public function __construct(private ActiveProfile $activeProfile, private ExchangeRates $rates) {}

    /**
     * Newest first, 50 at a time. ?incomplete=1 lists "look at later";
     * ?category_id= and ?q= narrow it down.
     */
    public function index(Request $request, MoneySpace $space): AnonymousResourceCollection
    {
        $request->validate([
            'incomplete' => ['sometimes', 'boolean'],
            'category_id' => ['sometimes', 'integer'],
        ]);

        $query = $space->expenses()
            ->with(['splits', 'createdBy'])
            ->withExists('receipt')
            ->latestFirst()
            ->when($request->boolean('incomplete'), fn ($q) => $q->incomplete())
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('splits', fn ($s) => $s->where('category_id', $request->integer('category_id'))));

        return ExpenseResource::collection($query->simplePaginate(50));
    }

    public function show(MoneySpace $space, MoneyExpense $expense): ExpenseResource
    {
        return new ExpenseResource($expense->load(['splits', 'createdBy'])->loadExists('receipt'));
    }

    public function store(StoreExpenseRequest $request, MoneySpace $space): JsonResponse
    {
        $expense = new MoneyExpense([
            'currency' => $space->home_currency,
            'spent_on' => now()->toDateString(),
            'created_by_profile_id' => $this->activeProfile->get()->id,
        ]);
        $expense->space()->associate($space);
        $this->save($expense, $request);

        return (new ExpenseResource($expense))->response()->setStatusCode(201);
    }

    public function update(StoreExpenseRequest $request, MoneySpace $space, MoneyExpense $expense): ExpenseResource
    {
        $this->save($expense, $request);

        return new ExpenseResource($expense);
    }

    public function destroy(MoneySpace $space, MoneyExpense $expense): Response
    {
        $expense->delete();

        return response()->noContent();
    }

    /**
     * Earlier descriptions, newest first, with the category and account used
     * last time, so typing "Tim" can fill in the rest.
     */
    public function suggestions(MoneySpace $space): JsonResponse
    {
        $seen = [];
        $list = [];
        $space->expenses()->with('splits')->latestFirst()->limit(400)->get()
            ->each(function (MoneyExpense $expense) use (&$seen, &$list) {
                $key = mb_strtolower(trim((string) $expense->description));
                if ($key === '' || isset($seen[$key]) || count($list) >= 150) {
                    return;
                }
                $seen[$key] = true;
                $list[] = [
                    'description' => $expense->description,
                    'category_id' => $expense->splits->count() === 1 ? $expense->splits->first()->category_id : null,
                    'account_id' => $expense->account_id,
                    'currency' => $expense->currency,
                ];
            });

        return response()->json(['data' => $list]);
    }

    private function save(MoneyExpense $expense, StoreExpenseRequest $request): void
    {
        $data = $request->validated();

        DB::transaction(function () use ($expense, $data) {
            $expense->fill(collect($data)->only(['description', 'amount', 'currency', 'spent_on', 'account_id'])->all());
            if (isset($data['description'])) {
                $expense->description = trim($data['description']) ?: null;
            }
            $expense->home_amount = $expense->amount === null
                ? null
                : $this->rates->convert($expense->amount, $expense->currency, $expense->space->home_currency, $expense->spent_on);
            $expense->save();

            if (array_key_exists('splits', $data)) {
                $expense->splits()->delete();
                $expense->splits()->createMany(array_map(fn ($split) => [
                    'category_id' => $split['category_id'],
                    'amount' => count($data['splits']) === 1 ? ($expense->amount ?? 0) : (int) $split['amount'],
                ], $data['splits']));
            } elseif ($expense->splits()->count() === 1) {
                // One category always holds the whole amount, even after the total changes.
                $expense->splits()->update(['amount' => $expense->amount ?? 0]);
            }
        });

        $expense->load(['splits', 'createdBy'])->loadExists('receipt');
    }
}
