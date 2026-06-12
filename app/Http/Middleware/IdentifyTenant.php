<?php
namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

class IdentifyTenant
{
    private array $platformDomains = ['api', 'app', 'www', 'admin', 'mail'];

    public function handle(Request $request, Closure $next)
    {
        $host       = $request->getHost();
        $baseDomain = config('app.base_domain', 'cloudfirm.co.uk');

        if ($this->isPlatformDomain($host, $baseDomain)) {
            // On platform domains, try X-Tenant header or tenant body param
            $slug = $request->header('X-Tenant') ?? $request->input('tenant');
            if ($slug) {
                $tenant = Tenant::where('slug', $slug)->where('status', 'active')->first();
                if ($tenant) {
                    $this->bindTenant($tenant);
                }
            }
            // No tenant header — routes that don't need tenant (health, webhook by slug) still work
            return $next($request);
        }

        $tenant = $this->resolveTenant($host, $baseDomain);

        if (!$tenant) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        if (!$tenant->isActive()) {
            return response()->json(['error' => 'Account suspended'], 403);
        }

        $this->bindTenant($tenant);

        return $next($request);
    }

    private function bindTenant(Tenant $tenant): void
    {
        App::instance('tenant', $tenant);
        Config::set('current_tenant', $tenant);
        Config::set('app.timezone', $tenant->timezone);
        date_default_timezone_set($tenant->timezone);
    }

    private function isPlatformDomain(string $host, string $baseDomain): bool
    {
        if ($host === $baseDomain) return true;
        foreach ($this->platformDomains as $sub) {
            if ($host === $sub . '.' . $baseDomain) return true;
        }
        return false;
    }

    private function resolveTenant(string $host, string $baseDomain): ?Tenant
    {
        $byCustomDomain = TenantDomain::where('domain', $host)
            ->where('type', 'custom')
            ->where('is_verified', true)
            ->with('tenant')
            ->first();

        if ($byCustomDomain) {
            return $byCustomDomain->tenant;
        }

        if (str_ends_with($host, '.' . $baseDomain)) {
            $slug = str_replace('.' . $baseDomain, '', $host);
            return Tenant::where('slug', $slug)->where('status', 'active')->first();
        }

        return null;
    }
}
