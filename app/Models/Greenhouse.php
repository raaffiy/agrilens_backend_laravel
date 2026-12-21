<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Greenhouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'location',
        'area_m2',
        'description',
        'image',
        'target_temp_min',
        'target_temp_max',
        'target_humidity_min',
        'target_humidity_max',
        'target_ph_min',
        'target_ph_max',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'area_m2' => 'float',
            'target_temp_min' => 'float',
            'target_temp_max' => 'float',
            'target_humidity_min' => 'float',
            'target_humidity_max' => 'float',
            'target_ph_min' => 'float',
            'target_ph_max' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plants(): HasMany
    {
        return $this->hasMany(GreenhousePlant::class);
    }

    public function environmentLogs(): HasMany
    {
        return $this->hasMany(EnvironmentLog::class);
    }

    public function latestEnvironmentLog(): HasOne
    {
        return $this->hasOne(EnvironmentLog::class)->latestOfMany('recorded_at');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(CareRecommendation::class);
    }
}

