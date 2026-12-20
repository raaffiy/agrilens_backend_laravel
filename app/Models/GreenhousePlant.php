<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GreenhousePlant extends Model
{
    use HasFactory;

    protected $fillable = [
        'greenhouse_id',
        'name',
        'variety',
        'planted_at',
        'estimated_harvest_at',
        'quantity',
        'status',
        'photo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'planted_at' => 'date:Y-m-d',
            'estimated_harvest_at' => 'date:Y-m-d',
            'quantity' => 'integer',
        ];
    }

    public function greenhouse(): BelongsTo
    {
        return $this->belongsTo(Greenhouse::class);
    }

    public function growthLogs(): HasMany
    {
        return $this->hasMany(PlantGrowthLog::class, 'plant_id');
    }

    public function careSchedules(): HasMany
    {
        return $this->hasMany(CareSchedule::class, 'plant_id');
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class, 'plant_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(CareRecommendation::class, 'plant_id');
    }

    public function harvestRecords(): HasMany
    {
        return $this->hasMany(HarvestRecord::class, 'plant_id');
    }

    public function aiDiagnoses(): HasMany
    {
        return $this->hasMany(AiDiagnosis::class, 'plant_id');
    }
}

