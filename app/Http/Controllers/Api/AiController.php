<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AnalyzeImageRequest;
use App\Models\AiDiagnosis;
use App\Models\GreenhousePlant;
use App\Services\CareRecommendationService;
use App\Services\FileUploadService;
use App\Services\GeminiAiService;
use App\Services\GroqAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class AiController extends Controller
{
    use PaginatesQueries;

    public function __construct(
        private readonly GeminiAiService $geminiAiService,
        private readonly GroqAiService $groqAiService,
        private readonly CareRecommendationService $recommendationService,
        private readonly FileUploadService $fileUploadService
    ) {
    }

    private function aiService(): GeminiAiService|GroqAiService
    {
        return trim((string) config('services.gemini.api_key')) !== ''
            ? $this->geminiAiService
            : $this->groqAiService;
    }

    /**
     * Legacy image endpoint kept compatible.
     */
    public function analyzeImage(AnalyzeImageRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $text = $this->aiService()->analyzeImage(
                $validated['base64'],
                $validated['mediaType']
            );

            return response()->json([
                'success' => true,
                'text' => $text,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Structured AI Camera plant & leaf diagnosis (with optional link to a greenhouse plant).
     */
    public function analyzePlant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'base64' => ['required', 'string'],
            'mediaType' => ['required', 'string', 'max:100'],
            'plant_id' => ['nullable', 'integer', 'exists:greenhouse_plants,id'],
        ]);

        try {
            $result = $this->aiService()->analyzePlantStructured(
                $validated['base64'],
                $validated['mediaType']
            );

            $user = $request->user('sanctum');
            $plantId = $validated['plant_id'] ?? null;

            if ($plantId && $user) {
                $plant = GreenhousePlant::with('greenhouse')->find($plantId);
                if ($plant && ! $user->isAdmin() && $plant->greenhouse->user_id !== $user->id) {
                    $plantId = null;
                }
            } else {
                $plantId = null;
            }

            $imagePath = $this->storeBase64Image($validated['base64'], $validated['mediaType']);

            $diagnosis = AiDiagnosis::create([
                'user_id' => $user?->id,
                'plant_id' => $plantId,
                'mode' => 'plant_vision',
                'image_path' => $imagePath,
                'input_payload' => ['mediaType' => $validated['mediaType']],
                'identified_plant' => $result['plant_name'],
                'leaf_condition' => $result['leaf_condition'],
                'disease_indication' => $result['disease_indication'],
                'nutrient_deficiency' => $result['nutrient_deficiency'],
                'summary' => $result['summary'] ?? null,
                'recommendations' => $result['handling_recommendations'],
                'result_details' => [
                    'is_plant' => $result['is_plant'],
                    'plant_name' => $result['plant_name'],
                    'leaf_condition' => $result['leaf_condition'],
                    'disease_indication' => $result['disease_indication'],
                    'nutrient_deficiency' => $result['nutrient_deficiency'],
                    'handling_recommendations' => $result['handling_recommendations'],
                    'summary' => $result['summary'] ?? '',
                ],
                'raw_response' => $result['raw_response'],
            ]);

            $createdRecommendation = null;
            if ($result['is_plant'] && $plantId) {
                $createdRecommendation = $this->recommendationService->createFromAiDiagnosis($diagnosis);
            }

            return response()->json([
                'success' => true,
                'diagnosis' => $diagnosis,
                'analysis' => $result,
                'recommendation_created' => $createdRecommendation,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Soil suitability crop recommendation using MANUAL input parameters (never photo-measured).
     */
    public function recommendSoilPlants(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'soil_ph' => ['required', 'numeric', 'min:0', 'max:14'],
            'soil_texture' => ['required', 'string', Rule::in(['lempung', 'berpasir', 'liat', 'humus', 'cocopeat_sekam'])],
            'soil_moisture_level' => ['required', 'string', Rule::in(['kering', 'lembap', 'basah'])],
            'drainage' => ['required', 'string', Rule::in(['baik', 'sedang', 'buruk'])],
            'sunlight_exposure' => ['required', 'string', Rule::in(['penuh', 'parsial', 'teduh'])],
            'notes' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'base64' => ['nullable', 'string'],
            'mediaType' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $result = $this->aiService()->recommendPlantsForSoil($validated);
            $user = $request->user('sanctum');

            $imagePath = null;
            if ($request->hasFile('photo')) {
                $imagePath = $this->fileUploadService->uploadImage($request->file('photo'), 'ai');
            } elseif (! empty($validated['base64'])) {
                $imagePath = $this->storeBase64Image(
                    $validated['base64'],
                    $validated['mediaType'] ?? 'image/jpeg'
                );
            }

            $inputPayload = [
                'soil_ph' => (float) $validated['soil_ph'],
                'soil_texture' => $validated['soil_texture'],
                'soil_moisture_level' => $validated['soil_moisture_level'],
                'drainage' => $validated['drainage'],
                'sunlight_exposure' => $validated['sunlight_exposure'],
                'notes' => $validated['notes'] ?? null,
            ];

            $diagnosis = AiDiagnosis::create([
                'user_id' => $user?->id,
                'mode' => 'soil_manual',
                'image_path' => $imagePath,
                'input_payload' => $inputPayload,
                'summary' => $result['soil_summary'] ?? null,
                'recommendations' => $result['recommended_plants'],
                'result_details' => [
                    'soil_summary' => $result['soil_summary'] ?? '',
                    'recommended_plants' => $result['recommended_plants'] ?? [],
                    'soil_improvement_tips' => $result['soil_improvement_tips'] ?? [],
                ],
                'raw_response' => $result['raw_response'],
            ]);

            return response()->json([
                'success' => true,
                'diagnosis' => $diagnosis,
                'result' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function diagnoses(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = AiDiagnosis::with('plant:id,name,greenhouse_id')
            ->orderByDesc('created_at');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginatedPayload($query, $request, 'diagnoses', 15));
        }

        return response()->json([
            'success' => true,
            'diagnoses' => $query->limit(30)->get(),
        ]);
    }

    private function storeBase64Image(string $base64, string $mediaType): ?string
    {
        $decoded = base64_decode($base64, true);
        if ($decoded === false || $decoded === '') {
            return null;
        }

        $ext = match ($mediaType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $filename = 'ai_' . now()->getTimestampMs() . '_' . Str::lower(Str::random(8)) . '.' . $ext;
        $relativePath = "uploads/ai/{$filename}";
        Storage::disk('public')->put($relativePath, $decoded);

        return '/' . $relativePath;
    }
}
