<?php

namespace App\Http\Middleware;

use App\Enums\DeskLanding;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectAwayFromDeskDashboard
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $landing = DeskLanding::for($request->user());

        if ($landing !== DeskLanding::Dashboard) {
            return redirect()->route($landing->routeName());
        }

        return $next($request);
    }
}
