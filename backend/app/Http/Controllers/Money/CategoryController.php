<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\MoneyCategory;
use App\Models\MoneySpace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * A space's categories. Archiving hides one from pickers but keeps it on
 * old expenses; there is no delete.
 */
class CategoryController extends Controller
{
    public function index(MoneySpace $space): JsonResponse
    {
        return response()->json(['data' => $space->categories()->ordered()->get()->map($this->present(...))]);
    }

    public function store(Request $request, MoneySpace $space): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'rollover' => ['sometimes', 'boolean'],
        ]);

        $category = $space->categories()->create([
            ...$data,
            'position' => ($space->categories()->max('position') ?? -1) + 1,
        ]);

        return response()->json(['data' => $this->present($category->refresh())], 201);
    }

    public function update(Request $request, MoneySpace $space, MoneyCategory $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:50'],
            'rollover' => ['sometimes', 'boolean'],
            'archived' => ['sometimes', 'boolean'],
        ]);

        $category->fill(collect($data)->except('archived')->all());
        if (array_key_exists('archived', $data)) {
            $category->archived_at = $data['archived'] ? ($category->archived_at ?? now()) : null;
        }
        $category->save();

        return response()->json(['data' => $this->present($category)]);
    }

    public function order(Request $request, MoneySpace $space): Response
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', Rule::exists('money_categories', 'id')->where('space_id', $space->id)],
        ]);

        DB::transaction(function () use ($data, $space) {
            foreach ($data['ids'] as $position => $id) {
                $space->categories()->whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->noContent();
    }

    /**
     * @return array{id: int, name: string, rollover: bool, archived: bool}
     */
    private function present(MoneyCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'rollover' => $category->rollover,
            'archived' => $category->archived_at !== null,
        ];
    }
}
