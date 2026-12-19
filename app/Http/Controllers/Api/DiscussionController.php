<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Discussion\StoreDiscussionRequest;
use App\Http\Requests\Discussion\UpdateDiscussionRequest;
use App\Models\Discussion;
use Illuminate\Http\JsonResponse;

class DiscussionController extends Controller
{
    public function index(): JsonResponse
    {
        $discussions = Discussion::orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($discussions);
    }

    public function store(StoreDiscussionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $discussion = Discussion::create([
            'user_id' => $validated['user_id'] ?? $validated['userId'] ?? null,
            'content' => $validated['content'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Diskusi berhasil dibuat',
            'id' => $discussion->id,
        ], 201);
    }

    public function update(UpdateDiscussionRequest $request, int $id): JsonResponse
    {
        $discussion = Discussion::find($id);

        if (! $discussion) {
            return response()->json(['error' => 'Diskusi tidak ditemukan'], 404);
        }

        $validated = $request->validated();

        $discussion->update([
            'content' => $validated['content'] ?? $discussion->content,
            'answer' => array_key_exists('answer', $validated) ? $validated['answer'] : $discussion->answer,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Diskusi berhasil diperbarui',
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $discussion = Discussion::find($id);

        if (! $discussion) {
            return response()->json(['error' => 'Diskusi tidak ditemukan'], 404);
        }

        $discussion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Diskusi berhasil dihapus',
        ]);
    }
}
