<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Client extends Model
{
    use SoftDeletes;
    protected $fillable = ['public_id','tenant_id','company_name','contact_name','email','phone','billing_email','billing_address','billing_city','billing_postcode','vat_number','company_number','rate_type','status','api_key','api_secret','webhook_url','webhook_enabled','email_automation','airtable_id','settings'];
    protected $hidden = ['api_key', 'api_secret'];
    protected $casts = ['webhook_enabled' => 'boolean', 'email_automation' => 'boolean', 'settings' => 'array'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function users() { return $this->hasMany(User::class); }

    public function generateApiKey(): string
    {
        $this->api_key = 'ck_' . Str::random(32);
        $this->api_secret = 'cs_' . Str::random(32);
        $this->save();
        return $this->api_key;
    }
}
