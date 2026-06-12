<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function show()
    {
        $tenant  = app('tenant');
        $setting = SiteSetting::firstOrCreate(['tenant_id' => $tenant->id], [
            'site_title'    => $tenant->name,
            'primary_color' => $tenant->primary_color ?? '#2563eb',
            'theme'         => 'modern',
        ]);

        return response()->json($setting);
    }

    public function update(Request $request)
    {
        $tenant = app('tenant');

        $request->validate([
            'site_title'         => 'sometimes|string|max:255',
            'tagline'            => 'sometimes|nullable|string|max:255',
            'logo_url'           => 'sometimes|nullable|string',
            'primary_color'      => 'sometimes|string|max:7',
            'theme'              => 'sometimes|in:modern,bold,minimal',
            'nav_items'          => 'sometimes|array',
            'contact_email'      => 'sometimes|nullable|email',
            'contact_phone'      => 'sometimes|nullable|string',
            'contact_address'    => 'sometimes|nullable|string',
            'social_links'       => 'sometimes|array',
            'google_analytics_id'=> 'sometimes|nullable|string',
        ]);

        $setting = SiteSetting::updateOrCreate(
            ['tenant_id' => $tenant->id],
            $request->only([
                'site_title', 'tagline', 'logo_url', 'favicon_url', 'primary_color',
                'theme', 'nav_items', 'contact_email', 'contact_phone',
                'contact_address', 'social_links', 'google_analytics_id',
            ])
        );

        return response()->json($setting);
    }
}
