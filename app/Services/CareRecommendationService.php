<?php

namespace App\Services;

use App\Models\AiDiagnosis;
use App\Models\CareRecommendation;
use App\Models\EnvironmentLog;
use App\Models\Greenhouse;
use App\Models\GreenhousePlant;
use App\Models\PlantGrowthLog;

class CareRecommendationService
{
    /**
     * Generate actionable recommendations from an environment reading.
     *
     * @return array<int, CareRecommendation>
     */
    public function evaluateEnvironment(Greenhouse $greenhouse, EnvironmentLog $log): array
    {
        $rules = [];

        if ($log->temperature_c > $greenhouse->target_temp_max) {
            $rules[] = [
                'severity' => $log->temperature_c > ($greenhouse->target_temp_max + 4) ? 'critical' : 'warning',
                'title' => 'Suhu Greenhouse Terlalu Tinggi',
                'text' => sprintf(
                    'Suhu terukur %.1f°C melebihi batas maksimal %.1f°C. Buka ventilasi, aktifkan kipas/mist cooling, atau pasang paranet tambahan.',
                    $log->temperature_c,
                    $greenhouse->target_temp_max
                ),
            ];
        } elseif ($log->temperature_c < $greenhouse->target_temp_min) {
            $rules[] = [
                'severity' => 'warning',
                'title' => 'Suhu Greenhouse Terlalu Rendah',
                'text' => sprintf(
                    'Suhu terukur %.1f°C di bawah batas minimal %.1f°C. Tutup ventilasi malam hari dan kurangi penyiraman berlebih.',
                    $log->temperature_c,
                    $greenhouse->target_temp_min
                ),
            ];
        }

        if ($log->air_humidity_pct > $greenhouse->target_humidity_max) {
            $rules[] = [
                'severity' => 'warning',
                'title' => 'Kelembapan Udara Tinggi (Risiko Jamur)',
                'text' => sprintf(
                    'Kelembapan udara %.1f%% melebihi %.1f%%. Tingkatkan sirkulasi udara untuk mencegah penyakit jamur dan embun tepung.',
                    $log->air_humidity_pct,
                    $greenhouse->target_humidity_max
                ),
            ];
        } elseif ($log->air_humidity_pct < $greenhouse->target_humidity_min) {
            $rules[] = [
                'severity' => 'info',
                'title' => 'Kelembapan Udara Rendah',
                'text' => sprintf(
                    'Kelembapan udara %.1f%% di bawah target %.1f%%. Lakukan pengabutan ringan pada pagi/siang hari.',
                    $log->air_humidity_pct,
                    $greenhouse->target_humidity_min
                ),
            ];
        }

        if ($log->soil_moisture_pct < 35) {
            $rules[] = [
                'severity' => $log->soil_moisture_pct < 25 ? 'critical' : 'warning',
                'title' => 'Media Tanam Kering — Perlu Penyiraman',
                'text' => sprintf(
                    'Kelembapan tanah %.1f%% (di bawah 35%%). Lakukan penyiraman segera secara merata pada area perakaran.',
                    $log->soil_moisture_pct
                ),
            ];
        } elseif ($log->soil_moisture_pct > 85) {
            $rules[] = [
                'severity' => 'warning',
                'title' => 'Media Tanam Terlalu Basah',
                'text' => sprintf(
                    'Kelembapan tanah %.1f%% terlalu jenuh. Tunda penyiraman dan periksa drainase media tanam untuk mencegah busuk akar.',
                    $log->soil_moisture_pct
                ),
            ];
        }

        if ($log->soil_ph < $greenhouse->target_ph_min) {
            $rules[] = [
                'severity' => 'warning',
                'title' => 'pH Tanah Terlalu Asam',
                'text' => sprintf(
                    'pH tanah %.2f berada di bawah target %.2f. Aplikasikan kapur dolomit atau kompos matang secara bertahap.',
                    $log->soil_ph,
                    $greenhouse->target_ph_min
                ),
            ];
        } elseif ($log->soil_ph > $greenhouse->target_ph_max) {
            $rules[] = [
                'severity' => 'warning',
                'title' => 'pH Tanah Terlalu Basa',
                'text' => sprintf(
                    'pH tanah %.2f melebihi batas %.2f. Tambahkan bahan organik seperti cocopeat, kompos daun, atau belerang pertanian dosis ringan.',
                    $log->soil_ph,
                    $greenhouse->target_ph_max
                ),
            ];
        }

        $created = [];
        foreach ($rules as $rule) {
            $created[] = $this->upsertUnresolved(
                greenhouseId: $greenhouse->id,
                plantId: null,
                source: 'rule_engine',
                severity: $rule['severity'],
                title: $rule['title'],
                text: $rule['text']
            );
        }

        return $created;
    }

    public function evaluateGrowth(GreenhousePlant $plant, PlantGrowthLog $growthLog): ?CareRecommendation
    {
        if ($growthLog->condition === 'sehat') {
            return null;
        }

        $severity = $growthLog->condition === 'sakit' ? 'critical' : 'warning';
        $title = $growthLog->condition === 'sakit'
            ? "Tanaman {$plant->name} Terindikasi Sakit"
            : "Tanaman {$plant->name} Perlu Perhatian";

        $text = $growthLog->condition === 'sakit'
            ? "Catatan perkembangan menunjukkan kondisi sakit ({$growthLog->notes}). Pisahkan atau amati tanaman, lakukan pemindaian AI Camera untuk identifikasi penyakit daun, dan evaluasi nutrisi serta drainase."
            : "Catatan perkembangan menandai perlu perhatian ({$growthLog->notes}). Periksa kecukupan air, pemupukan susulan, dan paparan cahaya pada {$plant->name}.";

        return $this->upsertUnresolved(
            greenhouseId: $plant->greenhouse_id,
            plantId: $plant->id,
            source: 'rule_engine',
            severity: $severity,
            title: $title,
            text: $text
        );
    }

    public function createFromAiDiagnosis(AiDiagnosis $diagnosis): ?CareRecommendation
    {
        if (! $diagnosis->plant_id || $diagnosis->mode !== 'plant_vision') {
            return null;
        }

        $plant = GreenhousePlant::find($diagnosis->plant_id);
        if (! $plant) {
            return null;
        }

        $diseaseText = strtolower((string) $diagnosis->disease_indication);
        $nutrientText = strtolower((string) $diagnosis->nutrient_deficiency);

        $isHealthyPhrase = static function (string $text): bool {
            if (trim($text) === '') {
                return true;
            }
            foreach (['tidak ada', 'tidak terlihat', 'tidak ditemukan', 'bebas penyakit', 'normal', 'tidak tampak'] as $ok) {
                if (str_contains($text, $ok)) {
                    return true;
                }
            }

            return false;
        };

        $hasIssue = ! $isHealthyPhrase($diseaseText) || ! $isHealthyPhrase($nutrientText);

        if (! $hasIssue) {
            return null;
        }

        $steps = is_array($diagnosis->recommendations)
            ? implode(' ', array_slice($diagnosis->recommendations, 0, 3))
            : (string) $diagnosis->recommendations;

        $title = "Hasil AI Camera: {$plant->name} ({$diagnosis->leaf_condition})";
        $text = trim(implode(' ', array_filter([
            $diagnosis->disease_indication ? "Indikasi: {$diagnosis->disease_indication}." : null,
            $diagnosis->nutrient_deficiency ? "Nutrisi: {$diagnosis->nutrient_deficiency}." : null,
            $steps ? "Penanganan: {$steps}" : null,
        ])));

        return $this->upsertUnresolved(
            greenhouseId: $plant->greenhouse_id,
            plantId: $plant->id,
            source: 'ai_camera',
            severity: 'warning',
            title: $title,
            text: $text
        );
    }

    private function upsertUnresolved(
        int $greenhouseId,
        ?int $plantId,
        string $source,
        string $severity,
        string $title,
        string $text
    ): CareRecommendation {
        $existing = CareRecommendation::where('greenhouse_id', $greenhouseId)
            ->where('plant_id', $plantId)
            ->where('title', $title)
            ->where('is_resolved', false)
            ->first();

        if ($existing) {
            $existing->update([
                'severity' => $severity,
                'recommendation_text' => $text,
            ]);

            return $existing->fresh();
        }

        return CareRecommendation::create([
            'greenhouse_id' => $greenhouseId,
            'plant_id' => $plantId,
            'source' => $source,
            'severity' => $severity,
            'title' => $title,
            'recommendation_text' => $text,
            'is_resolved' => false,
        ]);
    }
}

