<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Route extends Model
{
    use SoftDeletes;
    protected $fillable = ['public_id','tenant_id','vehicle_id','driver_id','name','route_date','status','start_time','end_time','notes'];
    protected $casts = ['route_date' => 'date'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function driver() { return $this->belongsTo(User::class, 'driver_id'); }
    public function bookings() { return $this->belongsToMany(Booking::class, 'route_bookings')->withPivot('stop_order','stop_type','estimated_arrival','actual_arrival')->orderByPivot('stop_order'); }
}
