<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\MoneyAccount;
use App\Models\MoneySpace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Labels for where money came from. Archived rather than deleted.
 */
class AccountController extends Controller
{
    public function index(MoneySpace $space): JsonResponse
    {
        return response()->json(['data' => $space->accounts()->orderBy('name')->get()->map($this->present(...))]);
    }

    public function store(Request $request, MoneySpace $space): JsonResponse
    {
        $account = $space->accounts()->create($request->validate([
            'name' => ['required', 'string', 'max:50'],
        ]));

        return response()->json(['data' => $this->present($account)], 201);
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

    /**
     * @return array{id: int, name: string, archived: bool}
     */
    private function present(MoneyAccount $account): array
    {
        return ['id' => $account->id, 'name' => $account->name, 'archived' => $account->archived_at !== null];
    }
}
