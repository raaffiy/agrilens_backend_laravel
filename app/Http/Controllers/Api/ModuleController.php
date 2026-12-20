<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Http\Requests\Module\StoreModuleRequest;
use App\Http\Requests\Module\UpdateModuleRequest;
use App\Models\Module;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    use PaginatesQueries;

    public function __construct(private readonly FileUploadService $fileUploadService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Module::orderBy('id', 'asc');

        if ($this->wantsPagination($request)) {
            return response()->json($this->paginatedPayload($query, $request, 'modules', 12));
        }

        return response()->json($query->get());
    }

    public function byCategory(string $category): JsonResponse
    {
        $decoded = urldecode($category);
        $modules = Module::where('category', $decoded)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json($modules);
    }

    public function show(int $id): JsonResponse
    {
        $module = Module::find($id);

        if (! $module) {
            return response()->json(['error' => 'Modul tidak ditemukan'], 404);
        }

        return response()->json($module);
    }

    public function store(StoreModuleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = $validated['user_id'] ?? $validated['userId'] ?? null;

        $imagePath = $request->input('image');
        if ($request->hasFile('image')) {
            $imagePath = $this->fileUploadService->uploadImage($request->file('image'), 'modules');
        }

        $module = Module::create([
            'user_id' => $userId,
            'image' => $imagePath ?: null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'short_desc' => $validated['short_desc'] ?? '',
            'long_desc' => $validated['long_desc'] ?? '',
            'benefits' => $validated['benefits'] ?? '',
            'planting_steps' => $validated['planting_steps'] ?? '',
            'care_tips' => $validated['care_tips'] ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Modul berhasil ditambahkan',
            'id' => $module->id,
            'module' => $module,
        ], 201);
    }

    public function update(UpdateModuleRequest $request, int $id): JsonResponse
    {
        $module = Module::find($id);

        if (! $module) {
            return response()->json(['error' => 'Modul tidak ditemukan'], 404);
        }

        $validated = $request->validated();
        $oldImage = $module->image;
        $imagePath = $oldImage;

        if ($request->hasFile('image')) {
            $imagePath = $this->fileUploadService->uploadImage($request->file('image'), 'modules');
            $this->fileUploadService->deleteImage($oldImage);
        } elseif ($request->filled('image') && $request->input('image') !== $oldImage) {
            $imagePath = $request->input('image');
            $this->fileUploadService->deleteImage($oldImage);
        }

        $userId = $validated['user_id'] ?? $validated['userId'] ?? $module->user_id;

        $module->update([
            'user_id' => $userId,
            'image' => $imagePath,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'short_desc' => $validated['short_desc'] ?? '',
            'long_desc' => $validated['long_desc'] ?? '',
            'benefits' => $validated['benefits'] ?? '',
            'planting_steps' => $validated['planting_steps'] ?? '',
            'care_tips' => $validated['care_tips'] ?? '',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Modul berhasil diperbarui',
            'module' => $module->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $module = Module::find($id);

        if (! $module) {
            return response()->json(['error' => 'Modul tidak ditemukan'], 404);
        }

        $oldImage = $module->image;
        $module->delete();

        $this->fileUploadService->deleteImage($oldImage);

        return response()->json([
            'success' => true,
            'message' => 'Modul berhasil dihapus',
        ]);
    }
}
