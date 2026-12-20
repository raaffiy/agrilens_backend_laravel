<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'greenhouse_id',
        'user_id',
        'device_code',
        'source',
        'temperature_c',
        'air_humidity_pct',
        'soil_moisture_pct',
        'soil_ph',
        'light_lux',
        'raw_payload',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature_c' => 'float',
            'air_humidity_pct' => 'float',
            'soil_moisture_pct' => 'float',
            'soil_ph' => 'float',
            'light_lux' => 'float',
            'raw_payload' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function greenhouse(): BelongsTo
    {
        return $this->belongsTo(Greenhouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

