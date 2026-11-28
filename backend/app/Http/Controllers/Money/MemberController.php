<?php

namespace App\Http\Controllers\Money;

use App\Auth\ActiveProfile;
use App\Gifts\GiftAccess;
use App\Http\Controllers\Controller;
use App\Models\MoneySpace;
use App\Models\MoneySpaceMember;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Sharing a space. The owner can add people they already know (the other
 * profiles on their account, or people in a shared family) and remove
 * them; anyone else can leave.
 */
class MemberController extends Controller
{
    public function __construct(private ActiveProfile $activeProfile, private GiftAccess $access) {}

    public function index(MoneySpace $space): JsonResponse
    {
        $me = $this->activeProfile->get();
        $members = $space->members()->with('profile')->orderBy('id')->get();
        $isOwner = $space->owner_profile_id === $me->id;

        return response()->json(['data' => [
            'members' => $members->map(fn (MoneySpaceMember $m) => [
                'id' => $m->id,
                'profile' => $this->person($m->profile),
                'is_owner' => $m->profile_id === $space->owner_profile_id,
                'is_me' => $m->profile_id === $me->id,
            ])->values(),
            'candidates' => $isOwner
                ? $this->candidates($me)->whereNotIn('id', $members->pluck('profile_id'))->map(fn ($p) => $this->person($p))->values()
                : [],
        ]]);
    }

    public function store(Request $request, MoneySpace $space): Response
    {
        $me = $this->activeProfile->get();
        abort_unless($space->owner_profile_id === $me->id, 403, 'Only the owner can share this.');

        $data = $request->validate([
            'profile_id' => ['required', 'integer', Rule::in($this->candidates($me)->pluck('id'))],
        ]);
        $space->members()->firstOrCreate(['profile_id' => $data['profile_id']]);

        return response()->noContent();
    }

    public function destroy(MoneySpace $space, MoneySpaceMember $member): Response
    {
        $me = $this->activeProfile->get();
        abort_if($member->profile_id === $space->owner_profile_id, 422, 'The owner can’t be removed.');
        abort_unless($space->owner_profile_id === $me->id || $member->profile_id === $me->id, 403);

        $member->delete();

        return response()->noContent();
    }

    /**
     * @return Collection<int, Profile>
     */
    private function candidates(Profile $me): Collection
    {
        return $this->access->sameAccount($me)
            ->concat($this->access->families($me)->flatMap(fn ($family) => $family['people']))
            ->unique('id')
            ->reject(fn (Profile $p) => $p->is($me))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * @return array{id: int, name: string, avatar_url: string|null}
     */
    private function person(Profile $profile): array
    {
        return ['id' => $profile->id, 'name' => $profile->name, 'avatar_url' => $profile->avatarUrl()];
    }
}
