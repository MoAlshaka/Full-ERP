<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Tenant;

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

            // Auto-suspension: Check if subscription has expired
            $tenant = Tenant::with('plan')->find(auth()->user()->tenant_id);

            if ($tenant && $tenant->status === 'suspended') {
                auth()->logout();
                return redirect()->route('tenant.login')
                    ->withErrors([___('Your account has been suspended. Please contact the administrator.')]);
            }

            if ($tenant && !$tenant->isSubscriptionActive()) {
                // Auto-suspend the tenant in the DB
                $tenant->update(['status' => 'suspended']);

                auth()->logout();
                return redirect()->route('tenant.login')
                    ->withErrors([___('Your subscription has expired. Please renew your plan to regain access.')]);
            }
        }

        return $next($request);
    }
}
