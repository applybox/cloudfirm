<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'public_id', 'tenant_id', 'title', 'slug', 'html', 'css', 'components',
        'meta_title', 'meta_description', 'is_homepage', 'is_published', 'sort_order',
    ];

    protected $casts = [
        'is_homepage'  => 'boolean',
        'is_published' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->public_id ??= Str::uuid());
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
