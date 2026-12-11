<?php

namespace PratikDabhi\Firewall\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AuthorizeDashboard
{
    /**
     * If the application defines the "viewFirewall" gate, it decides.
     * Otherwise the dashboard is only available in the local environment.
     */
    public function handle(Request $request, Closure $next)
    {
        $allowed = Gate::has('viewFirewall')
            ? Gate::allows('viewFirewall')
            : app()->environment('local');

        abort_unless($allowed, 403);

        return $next($request);
    }
}
