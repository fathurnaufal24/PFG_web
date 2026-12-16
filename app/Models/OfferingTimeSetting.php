<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfferingTimeSetting extends Model
{
    public const PERIODS = ['Morning', 'Afternoon', 'Evening', 'Night'];

    public const DEFAULTS = [
        'Morning' => ['08:00', '09:00', '10:00'],
        'Afternoon' => ['12:00', '13:00', '14:00'],
        'Evening' => ['15:00', '16:00', '17:00'],
        'Night' => ['19:00', '20:00'],
    ];

    protected $fillable = ['period', 'times'];

    protected $casts = [
        'times' => 'array',
    ];

    public static function normalizeTimes(array $times): array
    {
        return collect($times)->unique()->sort()->values()->all();
    }

    public static function optionsByPeriod(): array
    {
        $rows = static::all()->keyBy('period');
        $result = [];

        foreach (self::PERIODS as $period) {
            if (isset($rows[$period])) {
                $result[$period] = self::normalizeTimes($rows[$period]->times ?? []);
            } else {
                $result[$period] = self::DEFAULTS[$period];
            }
        }

        return $result;
    }

    public static function timesFor(string $period): array
    {
        return self::optionsByPeriod()[$period] ?? [];
    }
}
