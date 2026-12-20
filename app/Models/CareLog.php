<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'care_schedule_id',
        'user_id',
        'care_type',
        'performed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
        ];
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(GreenhousePlant::class, 'plant_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(CareSchedule::class, 'care_schedule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

