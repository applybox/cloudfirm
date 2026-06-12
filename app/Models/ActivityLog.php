<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'type', 'action', 'detail', 'meta', 'status', 'created_at'];

    protected $casts = [
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public static function record(int $tenantId, string $type, string $action, ?string $detail = null, array $meta = [], string $status = 'success'): void
    {
        static::create([
            'tenant_id'  => $tenantId,
            'type'       => $type,
            'action'     => $action,
            'detail'     => $detail,
            'meta'       => $meta ?: null,
            'status'     => $status,
            'created_at' => now(),
        ]);
    }

    public static function pruneOlderThan(int $days = 3): int
    {
        return static::where('created_at', '<', now()->subDays($days))->delete();
    }
}
