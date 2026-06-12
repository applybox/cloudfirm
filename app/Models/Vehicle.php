<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    use SoftDeletes;
    protected $fillable = ['public_id','tenant_id','warehouse_id','name','registration','type','capacity','ebike_capable','is_active','mot_due','insurance_due','notes'];
    protected $casts = ['is_active' => 'boolean', 'ebike_capable' => 'boolean', 'mot_due' => 'date', 'insurance_due' => 'date', 'notes' => 'array'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function routes() { return $this->hasMany(Route::class); }
}
