<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTenantScope
{
    public function handle(Request $request, Closure $next)
    {
        if (!app()->has('tenant')) {
            return response()->json(['error' => 'No tenant context'], 400);
        }
        return $next($request);
    }
}
