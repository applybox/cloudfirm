<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TenantDomain extends Model
{
    protected $fillable = [
        'public_id', 'tenant_id', 'domain', 'type',
        'is_primary', 'is_verified', 'verification_token', 'verified_at',
    ];

    protected $casts = ['is_primary' => 'boolean', 'is_verified' => 'boolean', 'verified_at' => 'datetime'];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->public_id ??= Str::uuid());
    }

    public function tenant() { return $this->belongsTo(Tenant::class); }
}
