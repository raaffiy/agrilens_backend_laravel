<?php

namespace App\Services;

use App\Models\EnvironmentLog;
use App\Models\Greenhouse;
use App\Models\User;

class EnvironmentLogService
{
    public function __construct(private readonly CareRecommendationService $recommendationService)
    {
    }

    /**
     * Unified ingestion point for both manual forms and future IoT sensor payloads.
     *
     * @param  array<string, mixed>  $data
     * @return array{log: EnvironmentLog, recommendations: array<int, \App\Models\CareRecommendation>}
     */
    public function record(Greenhouse $greenhouse, array $data, ?User $user = null): array
    {
        $log = EnvironmentLog::create([
            'greenhouse_id' => $greenhouse->id,
            'user_id' => $user?->id,
            'device_code' => $data['device_code'] ?? null,
            'source' => $data['source'] ?? 'manual',
            'temperature_c' => $data['temperature_c'],
            'air_humidity_pct' => $data['air_humidity_pct'],
            'soil_moisture_pct' => $data['soil_moisture_pct'],
            'soil_ph' => $data['soil_ph'],
            'light_lux' => $data['light_lux'] ?? null,
            'raw_payload' => $data['raw_payload'] ?? null,
            'recorded_at' => $data['recorded_at'] ?? now(),
        ]);

        $recommendations = $this->recommendationService->evaluateEnvironment($greenhouse, $log);

        return [
            'log' => $log,
            'recommendations' => $recommendations,
        ];
    }
}

