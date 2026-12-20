<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDiagnosis extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plant_id',
        'mode',
        'image_path',
        'input_payload',
        'identified_plant',
        'leaf_condition',
        'disease_indication',
        'nutrient_deficiency',
        'recommendations',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'recommendations' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plant(): BelongsTo
    {
        return $this->belongsTo(GreenhousePlant::class, 'plant_id');
    }
}

