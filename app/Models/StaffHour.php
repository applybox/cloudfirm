<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StaffHour extends Model
{
    protected $fillable = ['public_id','tenant_id','user_id','date_worked','hours_worked','overnight','expense_description','expense_value','expense_receipts'];
    protected $casts = ['date_worked' => 'date', 'overnight' => 'boolean', 'expense_receipts' => 'array', 'hours_worked' => 'decimal:2', 'expense_value' => 'decimal:2'];
    protected static function boot() { parent::boot(); static::creating(fn($m) => $m->public_id ??= Str::uuid()); }
    public function getRouteKeyName(): string { return 'public_id'; }
    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function user() { return $this->belongsTo(User::class); }
}
