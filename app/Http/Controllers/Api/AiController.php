<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AnalyzeImageRequest;
use App\Services\GroqAiService;
use Illuminate\Http\JsonResponse;
use Throwable;

class AiController extends Controller
{
    public function __construct(private readonly GroqAiService $groqAiService)
    {
    }

    public function analyzeImage(AnalyzeImageRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $text = $this->groqAiService->analyzeImage(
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

    public function generateQuiz(): JsonResponse
    {
        try {
            $quiz = $this->groqAiService->generateQuiz();

            return response()->json($quiz);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage() ?: 'Gagal menghasilkan kuis dari AI',
            ], 500);
        }
    }
}
