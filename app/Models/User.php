<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'public_id', 'tenant_id', 'name', 'email', 'phone', 'avatar',
        'role', 'password', 'is_active', 'permissions', 'api_token',
    ];

    protected $hidden = ['password', 'remember_token', 'api_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'permissions' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->public_id ??= Str::uuid());
    }

    public function getRouteKeyName(): string { return 'public_id'; }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function staffHours() { return $this->hasMany(StaffHour::class); }

    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isTenantAdmin(): bool { return in_array($this->role, ['tenant_admin', 'tenant_manager']); }
    public function isDriver(): bool { return $this->role === 'driver'; }
    public function isClient(): bool { return $this->role === 'client'; }
}
