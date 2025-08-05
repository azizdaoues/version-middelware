<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Tenant;

class SubscriptionExpiredMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Suppose the authenticated user is related to a tenant
        $user = Auth::user();
        if ($user && $user->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
            if ($tenant && $tenant->subscription_expire_at && $tenant->subscription_expire_at->isPast()) {
                return redirect()->route('tenant.subscription.expired');
            }
        }
        return $next($request);
    }
} 
