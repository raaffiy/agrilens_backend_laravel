<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantGrowthLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'user_id',
        'recorded_at',
        'height_cm',
        'leaf_count',
        'condition',
        'photo',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'height_cm' => 'float',
            'leaf_count' => 'integer',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(GreenhousePlant::class, 'plant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

