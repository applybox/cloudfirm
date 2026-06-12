<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id', 'name', 'slug', 'subdomain', 'custom_domain',
        'domain_verified_at', 'domain_verification_token',
        'logo', 'primary_color', 'secondary_color',
        'email', 'phone', 'address', 'country', 'timezone', 'currency',
        'plan', 'status', 'trial_ends_at', 'plan_expires_at', 'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
        'plan_expires_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->public_id ??= Str::uuid());
    }

    public function getRouteKeyName(): string { return 'public_id'; }

    public function domains() { return $this->hasMany(TenantDomain::class); }
    public function users() { return $this->hasMany(User::class); }
    public function warehouses() { return $this->hasMany(Warehouse::class); }
    public function vehicles() { return $this->hasMany(Vehicle::class); }
    public function clients() { return $this->hasMany(Client::class); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function routes() { return $this->hasMany(Route::class); }
    public function priceZones() { return $this->hasMany(PriceZone::class); }
    public function staffHours() { return $this->hasMany(StaffHour::class); }

    public function isActive(): bool { return $this->status === 'active'; }
    public function isOnTrial(): bool { return $this->trial_ends_at && $this->trial_ends_at->isFuture(); }

    public function subdomainUrl(): string
    {
        return 'https://' . $this->slug . '.' . config('app.base_domain');
    }

    public function primaryDomain(): string
    {
        return $this->custom_domain ?? $this->slug . '.' . config('app.base_domain');
    }
}
