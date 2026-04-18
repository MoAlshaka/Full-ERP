<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            if (auth()->user()->tenant_id === null) {
                // Not a tenant, shouldn't be here
                abort(403, 'Unauthorized access. Tenants only.');
            }
            setPermissionsTeamId(auth()->user()->tenant_id);
        }

        return $next($request);
    }
}
