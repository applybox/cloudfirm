<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TrackingEvent extends Model
{
    protected $fillable = ['public_id','booking_id','user_id','status','title','description','location','lat','lng','meta','occurred_at'];
    protected $casts = ['occurred_at' => 'datetime', 'meta' => 'array'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function user() { return $this->belongsTo(User::class); }
}
