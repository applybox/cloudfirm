<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'tenant_id', 'site_title', 'tagline', 'logo_url', 'favicon_url',
        'primary_color', 'theme', 'nav_items', 'contact_email',
        'contact_phone', 'contact_address', 'social_links', 'google_analytics_id',
    ];

    protected $casts = [
        'nav_items'    => 'array',
        'social_links' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
