<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Warehouse extends Model
{
    use SoftDeletes;
    protected $fillable = ['public_id','tenant_id','name','address','city','postcode','country','lat','lng','contact_name','contact_phone','contact_email','is_active'];
    protected $casts = ['is_active' => 'boolean', 'lat' => 'decimal:7', 'lng' => 'decimal:7'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function vehicles() { return $this->hasMany(Vehicle::class); }
}
