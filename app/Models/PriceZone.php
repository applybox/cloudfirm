<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PriceZone extends Model
{
    protected $fillable = ['public_id','tenant_id','name','description','postcodes','base_price','pickup_price','ebike_supplement','cargo_supplement','is_active'];
    protected $casts = ['postcodes' => 'array', 'is_active' => 'boolean', 'base_price' => 'decimal:2', 'pickup_price' => 'decimal:2', 'ebike_supplement' => 'decimal:2', 'cargo_supplement' => 'decimal:2'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
}
