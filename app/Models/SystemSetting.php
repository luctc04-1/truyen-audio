<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasUuids;

    protected $table = 'system_settings';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'setting_key',
        'setting_value',
    ];

    protected function casts(): array
    {
        return [
            'setting_value' => 'array', // JSONB -> PHP array
        ];
    }

    /**
     * Thời điểm hết hạn khuyến mãi "mở VIP toàn web" (null nếu không bật / đã hết hạn).
     */
    public static function vipFreeUntil(): ?\Illuminate\Support\Carbon
    {
        $value = static::where('setting_key', 'vip_free_until')->first()?->setting_value;
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }
        if (is_string($value) && str_starts_with($value, '"')) {
            $value = json_decode($value, true);
        }
        if (empty($value) || ! is_string($value)) {
            return null;
        }
        try {
            $until = \Illuminate\Support\Carbon::parse($value, 'Asia/Ho_Chi_Minh');
        } catch (\Throwable) {
            return null;
        }

        return $until->isFuture() ? $until : null;
    }

    public static function isVipFreeActive(): bool
    {
        return static::vipFreeUntil() !== null;
    }
}
