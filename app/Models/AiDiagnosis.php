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
        'summary',
        'recommendations',
        'result_details',
        'raw_response',
    ];

    protected $appends = ['parsed_result'];

    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'recommendations' => 'array',
            'result_details' => 'array',
        ];
    }

    /**
     * Normalized complete result structure (supports both new result_details column and legacy raw_response rows).
     *
     * @return array<string, mixed>
     */
    public function getParsedResultAttribute(): array
    {
        $details = is_array($this->result_details) ? $this->result_details : [];

        if (empty($details) && is_string($this->raw_response) && trim($this->raw_response) !== '') {
            $trimmed = trim($this->raw_response);
            if (str_starts_with($trimmed, '```')) {
                $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
                $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;
            }
            $decoded = json_decode(trim($trimmed), true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        }

        if ($this->mode === 'soil_manual') {
            return [
                'soil_summary' => $this->summary ?? ($details['soil_summary'] ?? ''),
                'recommended_plants' => $details['recommended_plants'] ?? ($this->recommendations ?? []),
                'soil_improvement_tips' => $details['soil_improvement_tips'] ?? [],
            ];
        }

        return [
            'is_plant' => (bool) ($details['is_plant'] ?? true),
            'plant_name' => $this->identified_plant ?? ($details['plant_name'] ?? 'Tanaman'),
            'leaf_condition' => $this->leaf_condition ?? ($details['leaf_condition'] ?? ''),
            'disease_indication' => $this->disease_indication ?? ($details['disease_indication'] ?? ''),
            'nutrient_deficiency' => $this->nutrient_deficiency ?? ($details['nutrient_deficiency'] ?? ''),
            'handling_recommendations' => $this->recommendations ?? ($details['handling_recommendations'] ?? []),
            'summary' => $this->summary ?? ($details['summary'] ?? ''),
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

