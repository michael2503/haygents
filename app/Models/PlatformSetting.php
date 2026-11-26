<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value', 'description'];

    public static function getFloat(string $key, float $default): float
    {
        $record = static::where('key', $key)->first();
        if (!$record || !is_numeric($record->value)) {
            return $default;
        }

        return (float) $record->value;
    }
}
