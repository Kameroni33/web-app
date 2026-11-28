<?php

namespace App\Http\Controllers\Money;

use App\Auth\ActiveProfile;
use App\Http\Controllers\Controller;
use App\Http\Resources\Money\SpaceResource;
use App\Models\MoneySpace;
use App\Money\ExchangeRates;
use App\Money\MoneySpaces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * The spaces the active profile can open, which one it used last, and the
 * member's own settings in each.
 */
class SpaceController extends Controller
{
    /**
     * Insight cards shown by default, in order.
     */
    public const DEFAULT_CARDS = ['next', 'period', 'categories', 'coming', 'review', 'recent'];

    public function __construct(private ActiveProfile $activeProfile, private MoneySpaces $spaces) {}

    public function index(): JsonResponse
    {
        $me = $this->activeProfile->get();
        $current = $this->spaces->current($me);

        return response()->json([
            'data' => $this->spaces->for($me)
                ->map(fn (MoneySpace $space) => new SpaceResource($space, $me->id, $space->is($current)))
                ->values(),
        ]);
    }

    /**
     * Remember this as the space to open next time, on any device.
     */
    public function open(MoneySpace $space): Response
    {
        $space->members()->where('profile_id', $this->activeProfile->get()->id)->update(['last_opened_at' => now()]);

        return response()->noContent();
    }

    public function update(Request $request, MoneySpace $space): SpaceResource
    {
        $me = $this->activeProfile->get();
        abort_unless($space->owner_profile_id === $me->id, 403, 'Only the owner can change this.');

        $space->update($request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'home_currency' => ['sometimes', Rule::in(ExchangeRates::CURRENCIES)],
        ]));

        return new SpaceResource($space->load('owner'), $me->id);
    }

    public function settings(MoneySpace $space): JsonResponse
    {
        return response()->json(['data' => $this->settingsFor($space)]);
    }

    public function updateSettings(Request $request, MoneySpace $space): JsonResponse
    {
        $data = $request->validate([
            'cards' => ['required', 'array', 'max:20'],
            'cards.*.id' => ['required', 'string', Rule::in(self::DEFAULT_CARDS)],
            'cards.*.visible' => ['required', 'boolean'],
        ]);

        $this->spaces->membership($space, $this->activeProfile->get())
            ->update(['settings' => ['cards' => $data['cards']]]);

        return response()->json(['data' => $this->settingsFor($space)]);
    }

    /**
     * Saved card choices, with any card added since filled in at the end.
     *
     * @return array{cards: list<array{id: string, visible: bool}>}
     */
    private function settingsFor(MoneySpace $space): array
    {
        $saved = collect($this->spaces->membership($space, $this->activeProfile->get())->settings['cards'] ?? [])
            ->filter(fn ($card) => in_array($card['id'] ?? null, self::DEFAULT_CARDS, true))
            ->unique('id')
            ->values();
        $missing = collect(self::DEFAULT_CARDS)
            ->diff($saved->pluck('id'))
            ->map(fn ($id) => ['id' => $id, 'visible' => true]);

        return ['cards' => $saved->concat($missing)->values()->all()];
    }
}
