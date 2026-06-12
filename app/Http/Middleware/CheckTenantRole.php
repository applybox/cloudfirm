<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Super admin bypasses all role checks
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check user belongs to current tenant
        $tenant = app('tenant');
        if ($user->tenant_id !== $tenant->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Check role
        if (!empty($roles) && !in_array($user->role, $roles)) {
            return response()->json(['error' => 'Insufficient permissions'], 403);
        }

        return $next($request);
    }
}
