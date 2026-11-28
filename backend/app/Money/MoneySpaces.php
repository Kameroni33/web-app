<?php

namespace App\Money;

use App\Enums\BudgetPeriod;
use App\Models\MoneySpace;
use App\Models\MoneySpaceMember;
use App\Models\Profile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finding and creating spaces. Every profile gets its own space the first
 * time it opens Money.
 */
class MoneySpaces
{
    /**
     * The spaces the profile belongs to, its own first.
     *
     * @return Collection<int, MoneySpace>
     */
    public function for(Profile $profile): Collection
    {
        if (! MoneySpace::where('owner_profile_id', $profile->id)->exists()) {
            $this->createFor($profile);
        }

        return MoneySpace::query()
            ->whereHas('members', fn ($q) => $q->where('profile_id', $profile->id))
            ->with(['owner', 'members' => fn ($q) => $q->where('profile_id', $profile->id)])
            ->get()
            ->sortBy(fn (MoneySpace $space) => [$space->owner_profile_id !== $profile->id, $space->id])
            ->values();
    }

    /**
     * The space the profile used last on any device.
     */
    public function current(Profile $profile): MoneySpace
    {
        $spaces = $this->for($profile);

        return $spaces->sortByDesc(fn (MoneySpace $space) => $space->members->first()?->last_opened_at?->getTimestamp() ?? 0)
            ->first();
    }

    public function createFor(Profile $profile): MoneySpace
    {
        return DB::transaction(function () use ($profile) {
            $space = new MoneySpace(['name' => $profile->name, 'home_currency' => 'CAD']);
            $space->owner()->associate($profile)->save();

            $space->members()->create(['profile_id' => $profile->id]);

            foreach (MoneySpace::DEFAULT_CATEGORIES as $position => [$name, $rollover]) {
                $space->categories()->create(['name' => $name, 'rollover' => $rollover, 'position' => $position]);
            }

            $space->budget()->create([
                'period' => BudgetPeriod::Monthly,
                'anchor_on' => now()->startOfMonth()->toDateString(),
            ]);

            return $space;
        });
    }

    public function membership(MoneySpace $space, Profile $profile): ?MoneySpaceMember
    {
        return $space->members()->where('profile_id', $profile->id)->first();
    }
}
