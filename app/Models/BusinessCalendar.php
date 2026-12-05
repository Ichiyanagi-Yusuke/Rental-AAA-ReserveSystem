<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessCalendar extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'date',
        'business_pattern_id',
        'season_year',
        'is_peak',
        'memo',
        'create_user_id',
        'update_user_id',
    ];

    protected $casts = [
        'date'    => 'date',
        'is_peak' => 'boolean',
    ];

    /**
     * シーズンの切替月（この月になったら次シーズンに切り替える）
     */
    public const SEASON_SWITCH_MONTH = 11;

    /**
     * 指定日時点のシーズン年を返す（例: 2026年11月〜2027年10月 → 2026）
     * 11月始まりでシーズンを切り替える運用に合わせる。
     */
    public static function seasonYearFor(?CarbonInterface $date = null): int
    {
        $date = $date ?? now();

        return $date->month >= self::SEASON_SWITCH_MONTH
            ? $date->year
            : $date->year - 1;
    }

    public function pattern()
    {
        return $this->belongsTo(BusinessPattern::class, 'business_pattern_id');
    }

    public function createUser()
    {
        return $this->belongsTo(User::class, 'create_user_id');
    }

    public function updateUser()
    {
        return $this->belongsTo(User::class, 'update_user_id');
    }
}
