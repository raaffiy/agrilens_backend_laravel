<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiAiService
{
    private function apiKey(): string
    {
        $key = trim((string) config('services.gemini.api_key'));

        if ($key === '') {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi pada server (.env).');
        }

        return $key;
    }

    private function endpoint(): string
    {
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $rawModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
        $model = preg_replace('/^models\//', '', $rawModel) ?: 'gemini-3.5-flash-lite';

        return "{$baseUrl}/models/{$model}:generateContent";
    }

    /**
     * Structured plant analysis via Google Gemini Vision (leaf condition, disease, nutrient deficiency, handling).
     *
     * @return array<string, mixed>
     */
    public function analyzePlantStructured(string $base64, string $mediaType): array
    {
        $cleanBase64 = preg_replace('/^data:[^;]+;base64,/', '', trim($base64)) ?? trim($base64);

        $prompt = implode("\n", [
            'Analisis foto tanaman ini dan kembalikan HANYA JSON murni (tanpa markdown/backtick) dengan struktur persis berikut:',
            '{',
            '  "is_plant": true,',
            '  "plant_name": "Nama jenis tanaman dalam Bahasa Indonesia (atau bukan tanaman jika is_plant false)",',
            '  "leaf_condition": "Ringkasan kondisi daun (mis. Sehat / Bercak Daun / Menguning / Layu)",',
            '  "disease_indication": "Indikasi penyakit atau hama yang terlihat, atau Tidak ada indikasi penyakit yang terlihat",',
            '  "nutrient_deficiency": "Indikasi gejala kekurangan nutrisi (mis. Defisiensi Nitrogen/Kalium/Magnesium), atau Tidak terlihat gejala defisiensi nutrisi",',
            '  "handling_recommendations": ["Langkah penanganan 1", "Langkah penanganan 2", "Langkah penanganan 3"],',
            '  "summary": "Ringkasan analisis 2-3 kalimat yang ramah dan praktis dalam Bahasa Indonesia"',
            '}',
            'Aturan ketat:',
            '1. Jika objek utama BUKAN tanaman (misal manusia, benda mati, bangunan, hewan, atau hanya tanah kosong tanpa tanaman), set "is_plant": false dan jelaskan singkat di "summary".',
            '2. Jangan mengklaim dapat mengukur kandungan pH/NPK kimia tanah dari foto.',
        ]);

        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey(),
        ])
            ->timeout(45)
            ->post($this->endpoint(), [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            [
                                'inline_data' => [
                                    'mime_type' => $mediaType,
                                    'data' => $cleanBase64,
                                ],
                            ],
                            [
                                'text' => $prompt,
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'maxOutputTokens' => 1200,
                ],
            ]);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException($errorMsg ?: 'Gagal berkomunikasi dengan Google Gemini API.');
        }

        $content = (string) $response->json('candidates.0.content.parts.0.text', '');
        $parsed = $this->decodeJsonContent($content);

        if (! is_array($parsed)) {
            throw new RuntimeException('Respons Gemini AI tidak berformat JSON yang valid.');
        }

        return [
            'is_plant' => (bool) ($parsed['is_plant'] ?? true),
            'plant_name' => (string) ($parsed['plant_name'] ?? 'Tanaman Tidak Dikenali'),
            'leaf_condition' => (string) ($parsed['leaf_condition'] ?? 'Perlu Pemeriksaan'),
            'disease_indication' => (string) ($parsed['disease_indication'] ?? 'Tidak ada indikasi khusus'),
            'nutrient_deficiency' => (string) ($parsed['nutrient_deficiency'] ?? 'Tidak terlihat defisiensi jelas'),
            'handling_recommendations' => is_array($parsed['handling_recommendations'] ?? null)
                ? array_values($parsed['handling_recommendations'])
                : [],
            'summary' => (string) ($parsed['summary'] ?? ''),
            'raw_response' => $content,
        ];
    }

    /**
     * Backward-compatible plant vision method returning formatted text.
     */
    public function analyzeImage(string $base64, string $mediaType): string
    {
        $structured = $this->analyzePlantStructured($base64, $mediaType);

        if (! $structured['is_plant']) {
            return 'ERROR: BUKAN_TANAMAN';
        }

        $steps = implode("\n- ", $structured['handling_recommendations']);

        return implode("\n\n", array_filter([
            "Jenis Tanaman: {$structured['plant_name']}",
            "Kondisi Daun: {$structured['leaf_condition']}",
            "Indikasi Penyakit/Hama: {$structured['disease_indication']}",
            "Gejala Nutrisi: {$structured['nutrient_deficiency']}",
            $steps !== '' ? "Rekomendasi Penanganan:\n- {$steps}" : null,
            $structured['summary'] !== '' ? "Ringkasan:\n{$structured['summary']}" : null,
        ]));
    }

    /**
     * Recommend suitable crops based on MANUAL soil characteristic inputs (pH, texture, moisture, drainage, sunlight).
     *
     * @param  array<string, mixed>  $soilParams
     * @return array<string, mixed>
     */
    public function recommendPlantsForSoil(array $soilParams): array
    {
        $prompt = sprintf(
            <<<'PROMPT'
Berdasarkan data input manual karakteristik tanah greenhouse berikut:
- pH Tanah: %s
- Tekstur Tanah / Media: %s
- Tingkat Kelembapan: %s
- Drainase: %s
- Paparan Sinar Matahari: %s
- Catatan Tambahan: %s

Berikan rekomendasi jenis tanaman yang cocok ditanam beserta penyiapan media tanam.
Kembalikan HANYA JSON murni dengan struktur:
{
  "soil_summary": "Penilaian singkat kondisi tanah berdasarkan data input manual",
  "recommended_plants": [
    {
      "name": "Nama Tanaman",
      "suitability": "Sangat Cocok / Cocok",
      "reason": "Alasan agronomi singkat",
      "media_tips": "Tips penyesuaian media/perawatan awal"
    }
  ],
  "soil_improvement_tips": ["Tips perbaikan media 1", "Tips perbaikan media 2"]
}
PROMPT,
            $soilParams['soil_ph'],
            $soilParams['soil_texture'],
            $soilParams['soil_moisture_level'],
            $soilParams['drainage'],
            $soilParams['sunlight_exposure'],
            $soilParams['notes'] ?? '-'
        );

        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey(),
        ])
            ->timeout(45)
            ->post($this->endpoint(), [
                'systemInstruction' => [
                    'parts' => [
                        [
                            'text' => 'Anda adalah ahli agronomi greenhouse. Berikan analisis berbasis data parameter tanah manual yang diberikan pengguna secara akurat dalam Bahasa Indonesia.',
                        ],
                    ],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'maxOutputTokens' => 1200,
                ],
            ]);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException($errorMsg ?: 'Gagal menghasilkan rekomendasi tanaman dari Gemini AI.');
        }

        $content = (string) $response->json('candidates.0.content.parts.0.text', '');
        $parsed = $this->decodeJsonContent($content);

        if (! is_array($parsed)) {
            throw new RuntimeException('Format rekomendasi tanah dari Gemini AI tidak valid.');
        }

        return [
            'soil_summary' => (string) ($parsed['soil_summary'] ?? ''),
            'recommended_plants' => is_array($parsed['recommended_plants'] ?? null)
                ? array_values($parsed['recommended_plants'])
                : [],
            'soil_improvement_tips' => is_array($parsed['soil_improvement_tips'] ?? null)
                ? array_values($parsed['soil_improvement_tips'])
                : [],
            'raw_response' => $content,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJsonContent(string $content): ?array
    {
        $trimmed = trim($content);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
            $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode(trim($trimmed), true);

        return is_array($decoded) ? $decoded : null;
    }
}

