<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id','reference','tenant_id','client_id','vehicle_id','warehouse_id',
        'job_type','status','sub_status',
        'collection_date','collection_address','collection_city','collection_postcode','collection_driver_id',
        'delivery_date','delivery_address','delivery_city','delivery_postcode','delivery_driver_id',
        'consumer_name','consumer_email','consumer_phone',
        'price_zone','price','invoice_number','invoice_date',
        'tracking_token','client_reference','airtable_id','requested_at','notes','meta',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'requested_at'   => 'datetime',
        'delivery_date' => 'date',
        'invoice_date' => 'date',
        'price' => 'decimal:2',
        'meta' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($m) {
            $m->public_id ??= Str::uuid();
            $m->tracking_token ??= Str::random(32);
        });
    }

    public function getRouteKeyName(): string { return 'public_id'; }

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function client() { return $this->belongsTo(Client::class); }
    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function items() { return $this->hasMany(BookingItem::class); }
    public function trackingEvents() { return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at'); }
    public function handover() { return $this->hasOne(Handover::class); }
    public function collectionDriver() { return $this->belongsTo(User::class, 'collection_driver_id'); }
    public function deliveryDriver() { return $this->belongsTo(User::class, 'delivery_driver_id'); }

    public function trackingUrl(): string
    {
        return url('/track/' . $this->tracking_token);
    }

    public function addTrackingEvent(string $status, string $title, string $description = null): TrackingEvent
    {
        return $this->trackingEvents()->create([
            'public_id' => Str::uuid(),
            'status' => $status,
            'title' => $title,
            'description' => $description,
            'occurred_at' => now(),
        ]);
    }
}
