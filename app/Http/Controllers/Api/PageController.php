<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index()
    {
        $tenant = app('tenant');
        $pages = Page::where('tenant_id', $tenant->id)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get(['public_id', 'title', 'slug', 'is_homepage', 'is_published', 'sort_order', 'updated_at']);

        return response()->json($pages);
    }

    public function store(Request $request)
    {
        $tenant = app('tenant');

        $request->validate([
            'title'      => 'required|string|max:255',
            'slug'       => 'required|string|max:100|regex:/^[a-z0-9-]*$/',
            'is_homepage'=> 'boolean',
        ]);

        if ($request->boolean('is_homepage')) {
            Page::where('tenant_id', $tenant->id)->update(['is_homepage' => false]);
        }

        $page = Page::create([
            'tenant_id'   => $tenant->id,
            'title'       => $request->title,
            'slug'        => $request->slug,
            'is_homepage' => $request->boolean('is_homepage'),
            'is_published'=> false,
            'sort_order'  => Page::where('tenant_id', $tenant->id)->count(),
        ]);

        return response()->json($page, 201);
    }

    public function show(string $publicId)
    {
        $tenant = app('tenant');
        $page = Page::where('public_id', $publicId)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        return response()->json($page);
    }

    public function update(Request $request, string $publicId)
    {
        $tenant = app('tenant');
        $page = Page::where('public_id', $publicId)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $request->validate([
            'title'            => 'sometimes|string|max:255',
            'slug'             => 'sometimes|string|max:100|regex:/^[a-z0-9-]*$/',
            'html'             => 'sometimes|string',
            'css'              => 'sometimes|string',
            'components'       => 'sometimes|string',
            'meta_title'       => 'sometimes|nullable|string|max:255',
            'meta_description' => 'sometimes|nullable|string|max:500',
            'is_published'     => 'sometimes|boolean',
            'is_homepage'      => 'sometimes|boolean',
            'sort_order'       => 'sometimes|integer',
        ]);

        if ($request->boolean('is_homepage') && !$page->is_homepage) {
            Page::where('tenant_id', $tenant->id)->update(['is_homepage' => false]);
        }

        $page->update($request->only([
            'title', 'slug', 'html', 'css', 'components',
            'meta_title', 'meta_description', 'is_published', 'is_homepage', 'sort_order',
        ]));

        return response()->json($page);
    }

    public function destroy(string $publicId)
    {
        $tenant = app('tenant');
        $page = Page::where('public_id', $publicId)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        if ($page->is_homepage) {
            return response()->json(['error' => 'Cannot delete homepage.'], 422);
        }

        $page->delete();
        return response()->json(['message' => 'Page deleted.']);
    }

    // Public endpoint — no auth, returns rendered page by slug
    public function publicShow(Request $request, string $tenantSlug, string $slug = '')
    {
        $tenant = \App\Models\Tenant::where('slug', $tenantSlug)->where('status', 'active')->firstOrFail();

        $page = $slug === ''
            ? Page::where('tenant_id', $tenant->id)->where('is_homepage', true)->where('is_published', true)->first()
            : Page::where('tenant_id', $tenant->id)->where('slug', $slug)->where('is_published', true)->first();

        if (!$page) {
            return response()->json(['error' => 'Page not found'], 404);
        }

        $settings = \App\Models\SiteSetting::where('tenant_id', $tenant->id)->first();

        return response()->json([
            'title'       => $page->meta_title ?? $page->title,
            'description' => $page->meta_description,
            'html'        => $page->html,
            'css'         => $page->css,
            'site'        => $settings ? [
                'name'          => $settings->site_title ?? $tenant->name,
                'primary_color' => $settings->primary_color,
                'theme'         => $settings->theme,
                'logo_url'      => $settings->logo_url,
                'nav_items'     => $settings->nav_items ?? [],
                'contact_email' => $settings->contact_email,
                'contact_phone' => $settings->contact_phone,
            ] : ['name' => $tenant->name, 'nav_items' => []],
        ]);
    }
}
