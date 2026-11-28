<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Http\Resources\Money\ExpenseResource;
use App\Models\MoneySpace;
use App\Money\PeriodSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everything the Insights home shows, for the period containing ?date
 * (today by default).
 */
class SummaryController extends Controller
{
    public function __invoke(Request $request, MoneySpace $space, PeriodSummary $summary): JsonResponse
    {
        $request->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);
        $today = CarbonImmutable::today();
        $date = $request->filled('date') ? CarbonImmutable::parse($request->string('date')) : $today;

        $recent = $space->expenses()->with(['splits', 'createdBy'])->withExists('receipt')->latestFirst()->limit(5)->get();

        return response()->json(['data' => [
            ...$summary->for($space, $date, $today),
            'incomplete_count' => $space->expenses()->incomplete()->count(),
            'recent' => ExpenseResource::collection($recent),
        ]]);
    }
}
