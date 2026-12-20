<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'care_type',
        'title',
        'frequency_days',
        'next_due_date',
        'dosage_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'frequency_days' => 'integer',
            'next_due_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(GreenhousePlant::class, 'plant_id');
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class);
    }
}

