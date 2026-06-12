<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BookingItem extends Model
{
    protected $fillable = ['public_id','booking_id','position','description','serial_number','is_ebike','is_cargo','weight_kg','condition','photos','meta'];
    protected $casts = ['is_ebike' => 'boolean', 'is_cargo' => 'boolean', 'photos' => 'array', 'meta' => 'array'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function booking() { return $this->belongsTo(Booking::class); }
}
