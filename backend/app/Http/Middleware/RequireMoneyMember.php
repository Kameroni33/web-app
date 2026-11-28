<?php

namespace App\Http\Middleware;

use App\Auth\ActiveProfile;
use App\Models\MoneySpace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Money routes under /money/spaces/{space} are for the space's members
 * only. Anyone else gets a 404, so a space's existence isn't revealed.
 */
class RequireMoneyMember
{
    public function __construct(private ActiveProfile $activeProfile) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $space = $request->route('space');
        $profile = $this->activeProfile->get();

        abort_unless($space instanceof MoneySpace && $profile !== null && $space->hasMember($profile), 404);

        return $next($request);
    }
}
