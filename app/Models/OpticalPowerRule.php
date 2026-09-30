<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpticalPowerRule extends Model
{
    protected $fillable = [
        'rule_name',
        'high_power',
        'low_power',
        'color_code',
        'remarks',
        'is_active',
    ];

    protected $casts = [
        'high_power' => 'decimal:3',
        'low_power' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    /**
     * Determine status color for a given optical power dBm.
     */
    public static function getColorForPower(float $power): string
    {
        $rules = static::where('is_active', true)->get();
        foreach ($rules as $rule) {
            $min = min((float) $rule->high_power, (float) $rule->low_power);
            $max = max((float) $rule->high_power, (float) $rule->low_power);
            if ($power >= $min && $power <= $max) {
                return $rule->color_code;
            }
        }

        return 'gray';
    }
}
