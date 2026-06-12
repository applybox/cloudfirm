<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Handover extends Model
{
    protected $fillable = [
        'public_id','booking_id','driver_id','delivery_completed','recipient_name','recipient_relation','new_owner_present',
        'brakes_explained','gears_explained','tyres_explained','saddle_height_set','bar_position_ok','test_ride_completed','warranty_explained',
        'is_ebike','charging_explained','battery_removal_explained','control_unit_explained',
        'has_front_suspension','front_sag_set','has_rear_suspension','rear_sag_set',
        'customer_signature','photos','documents_handed_over','photo_social_permission',
        'failure_reason','notes','ip_address','completed_at',
    ];
    protected $casts = [
        'delivery_completed' => 'boolean', 'new_owner_present' => 'boolean',
        'brakes_explained' => 'boolean', 'gears_explained' => 'boolean',
        'tyres_explained' => 'boolean', 'saddle_height_set' => 'boolean',
        'bar_position_ok' => 'boolean', 'test_ride_completed' => 'boolean',
        'warranty_explained' => 'boolean', 'is_ebike' => 'boolean',
        'charging_explained' => 'boolean', 'battery_removal_explained' => 'boolean',
        'control_unit_explained' => 'boolean', 'has_front_suspension' => 'boolean',
        'front_sag_set' => 'boolean', 'has_rear_suspension' => 'boolean',
        'rear_sag_set' => 'boolean', 'documents_handed_over' => 'boolean',
        'photo_social_permission' => 'boolean', 'photos' => 'array', 'completed_at' => 'datetime',
    ];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function driver() { return $this->belongsTo(User::class, 'driver_id'); }
}
