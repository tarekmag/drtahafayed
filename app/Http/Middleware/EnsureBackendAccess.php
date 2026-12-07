<?php

namespace App\Http\Middleware;

use App\Enums\DeskLanding;
use App\Support\Authorization\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackendAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->can(Permissions::AccessBackend)) {
            return $next($request);
        }

        if ($user?->can(Permissions::DeskAccess)) {
            return redirect()->route(DeskLanding::for($user)->routeName());
        }

        abort(403);
    }
}
