<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqAiService
{
    private function apiKey(): string
    {
        $key = (string) config('services.groq.api_key');

        if ($key === '') {
            throw new RuntimeException('GROQ_API_KEY belum dikonfigurasi pada server (.env).');
        }

        return $key;
    }

    private function endpoint(): string
    {
        return rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/') . '/chat/completions';
    }

    /**
     * Analyze a plant or soil image using Groq Vision model.
     */
    public function analyzeImage(string $base64, string $mediaType): string
    {
        $response = Http::withToken($this->apiKey())
            ->timeout(45)
            ->post($this->endpoint(), [
                'model' => 'meta-llama/llama-4-scout-17b-16e-instruct',
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mediaType};base64,{$base64}",
                                ],
                            ],
                            [
                                'type' => 'text',
                                'text' => implode("\n", [
                                    'Analisis gambar ini dengan aturan ketat:',
                                    '1. Validasi: Periksa apakah objek utama adalah tanaman (pohon, sayur, bunga, daun) atau tanah.',
                                    '2. Jika objek utama BUKAN tanaman atau tanah (misalnya manusia, kendaraan, bangunan, hewan, barang elektronik, atau objek lainnya), berikan jawaban persis seperti ini: "ERROR: BUKAN_TANAMAN_ATAU_TANAH".',
                                    '3. Jika objek utama adalah TANAH: Berikan deskripsi detail tentang jenis tanah tersebut, kondisinya, dan berikan rekomendasi tanaman apa saja yang cocok ditanam di tanah tersebut.',
                                    '4. Jika objek utama adalah TANAMAN: Berikan deskripsi detail tentang jenis tanaman tersebut, kondisinya (sehat/sakit), dan berikan solusi atau masukan perawatan yang tepat untuk tanaman tersebut.',
                                    '5. Berikan jawaban dalam Bahasa Indonesia yang ramah dan profesional.',
                                ]),
                            ],
                        ],
                    ],
                ],
                'max_tokens' => 1000,
            ]);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException($errorMsg ?: 'Gagal berkomunikasi dengan Groq AI.');
        }

        $text = $response->json('choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Respons AI kosong.');
        }

        return $text;
    }

    /**
     * Generate 5 multiple-choice agricultural quiz questions via Groq LLM.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generateQuiz(): array
    {
        $response = Http::withToken($this->apiKey())
            ->timeout(45)
            ->post($this->endpoint(), [
                'model' => 'llama-3.3-70b-versatile',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Anda adalah pakar pertanian dan edukasi. Tugas Anda adalah membuat soal kuis yang edukatif dan menarik.',
                    ],
                    [
                        'role' => 'user',
                        'content' => <<<'PROMPT'
Buatlah 5 soal kuis pilihan ganda tentang pertanian (budidaya tanaman, teknologi pertanian, pupuk, hama, dll) dalam format JSON murni.
Format harus berupa JSON object dengan key "questions" berisi array of objects berstruktur:
{
  "q": "Pertanyaan dalam Bahasa Indonesia",
  "a": ["Pilihan A", "Pilihan B", "Pilihan C", "Pilihan D"],
  "correct": 0,
  "emoji": "🌿"
}
PENTING: Hanya berikan JSON murni tanpa penjelasan atau markdown.
PROMPT,
                    ],
                ],
                'response_format' => ['type' => 'json_object'],
            ]);

        if ($response->failed()) {
            $errorMsg = $response->json('error.message') ?? $response->body();
            throw new RuntimeException($errorMsg ?: 'Gagal menghasilkan kuis dari AI.');
        }

        $content = (string) $response->json('choices.0.message.content', '');
        $parsed = json_decode($content, true);

        if (! is_array($parsed)) {
            throw new RuntimeException('Gagal memproses format kuis dari AI.');
        }

        if (array_is_list($parsed)) {
            return $parsed;
        }

        $questions = $parsed['questions'] ?? $parsed['quizzes'] ?? reset($parsed);

        if (! is_array($questions)) {
            throw new RuntimeException('Format soal kuis dari AI tidak valid.');
        }

        return array_values($questions);
    }
}
