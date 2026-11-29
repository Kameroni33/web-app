<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\MoneyAccount;
use App\Models\MoneySpace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Labels for where money came from, in a hand-picked order. Archived
 * rather than deleted, unless nothing uses an archived one.
 */
class AccountController extends Controller
{
    public function index(MoneySpace $space): JsonResponse
    {
        return response()->json(['data' => $space->accounts()->orderBy('position')->orderBy('id')->get()->map($this->present(...))]);
    }

    /**
     * New accounts go to the bottom.
     */
    public function store(Request $request, MoneySpace $space): JsonResponse
    {
        $account = $space->accounts()->create([
            ...$request->validate(['name' => ['required', 'string', 'max:50']]),
            'position' => ($space->accounts()->max('position') ?? -1) + 1,
        ]);

        return response()->json(['data' => $this->present($account->refresh())], 201);
    }

    public function update(Request $request, MoneySpace $space, MoneyAccount $account): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:50'],
            'archived' => ['sometimes', 'boolean'],
        ]);

        $account->fill(collect($data)->except('archived')->all());
        if (array_key_exists('archived', $data)) {
            $account->archived_at = $data['archived'] ? ($account->archived_at ?? now()) : null;
        }
        $account->save();

        return response()->json(['data' => $this->present($account)]);
    }

    public function destroy(MoneySpace $space, MoneyAccount $account): Response
    {
        abort_if($account->archived_at === null, 422, 'Archive it before deleting it.');
        abort_if($account->isInUse(), 422, 'Expenses or bills still use it, so it can only be archived.');

        $account->delete();

        return response()->noContent();
    }

    /**
     * Save a hand-picked order: the ids from top to bottom.
     */
    public function order(Request $request, MoneySpace $space): Response
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct', Rule::exists('money_accounts', 'id')->where('space_id', $space->id)],
        ]);

        DB::transaction(function () use ($data, $space) {
            foreach ($data['ids'] as $position => $id) {
                $space->accounts()->whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->noContent();
    }

    /**
     * @return array{id: int, name: string, archived: bool, in_use: bool}
     */
    private function present(MoneyAccount $account): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'archived' => $account->archived_at !== null,
            'in_use' => $account->isInUse(),
        ];
    }
}
