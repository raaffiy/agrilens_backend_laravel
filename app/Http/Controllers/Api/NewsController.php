<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Http\Requests\News\StoreNewsRequest;
use App\Http\Requests\News\UpdateNewsRequest;
use App\Models\News;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    use PaginatesQueries;

    public function __construct(private readonly FileUploadService $fileUploadService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = News::select(['id', 'image', 'title', 'category', 'post_date', 'long_desc'])
            ->orderBy('post_date', 'desc')
            ->orderBy('id', 'desc');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginatedPayload($query, $request, 'news', 12));
        }

        return response()->json($query->get());
    }

    public function show(int $id): JsonResponse
    {
        $news = News::find($id);

        if (! $news) {
            return response()->json(['error' => 'Berita tidak ditemukan'], 404);
        }

        return response()->json($news);
    }

    public function store(StoreNewsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = $validated['user_id'] ?? $validated['userId'] ?? null;

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->fileUploadService->uploadImage($request->file('image'), 'news');
        }

        $news = News::create([
            'user_id' => $userId,
            'image' => $imagePath,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'post_date' => $validated['post_date'],
            'long_desc' => $validated['long_desc'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berita berhasil ditambahkan',
            'id' => $news->id,
            'news' => $news,
        ], 201);
    }

    public function update(UpdateNewsRequest $request, int $id): JsonResponse
    {
        $news = News::find($id);

        if (! $news) {
            return response()->json(['error' => 'Berita tidak ditemukan'], 404);
        }

        $validated = $request->validated();
        $oldImage = $news->image;
        $imagePath = $oldImage;

        if ($request->hasFile('image')) {
            $imagePath = $this->fileUploadService->uploadImage($request->file('image'), 'news');
            $this->fileUploadService->deleteImage($oldImage);
        }

        $userId = $validated['user_id'] ?? $validated['userId'] ?? $news->user_id;

        $news->update([
            'user_id' => $userId,
            'image' => $imagePath,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'post_date' => $validated['post_date'],
            'long_desc' => $validated['long_desc'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Berita berhasil diperbarui',
            'news' => $news->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $news = News::find($id);

        if (! $news) {
            return response()->json(['error' => 'Berita tidak ditemukan'], 404);
        }

        $oldImage = $news->image;
        $news->delete();

        $this->fileUploadService->deleteImage($oldImage);

        return response()->json([
            'success' => true,
            'message' => 'Berita berhasil dihapus',
        ]);
    }
}
