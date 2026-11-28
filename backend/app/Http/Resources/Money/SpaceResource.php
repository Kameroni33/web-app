<?php

namespace App\Http\Resources\Money;

use App\Models\MoneySpace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A space as one of its members sees it in the switcher.
 *
 * @mixin MoneySpace
 */
class SpaceResource extends JsonResource
{
    public function __construct(MoneySpace $resource, private ?int $viewerId = null, private bool $current = false)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'home_currency' => $this->home_currency,
            'owner' => ['id' => $this->owner->id, 'name' => $this->owner->name],
            'is_owner' => $this->owner_profile_id === $this->viewerId,
            'current' => $this->current,
        ];
    }
}
