<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class ClientUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'public_id', 'tenant_id', 'client_id', 'name', 'email', 'phone', 'mobile',
        'role', 'password', 'is_active', 'must_reset_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active'           => 'boolean',
        'must_reset_password' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(fn($m) => $m->public_id ??= Str::uuid());
    }

    public function getRouteKeyName(): string { return 'public_id'; }

    public function tenant()  { return $this->belongsTo(Tenant::class); }
    public function client()  { return $this->belongsTo(Client::class); }
}
