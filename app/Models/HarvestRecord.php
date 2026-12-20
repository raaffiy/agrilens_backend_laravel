<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'user_id',
        'scheduled_date',
        'harvested_at',
        'quantity',
        'unit',
        'quality_grade',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date:Y-m-d',
            'harvested_at' => 'date:Y-m-d',
            'quantity' => 'float',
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

