<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CareLog;
use App\Models\CareRecommendation;
use App\Models\CareSchedule;
use App\Models\EnvironmentLog;
use App\Models\Greenhouse;
use App\Models\GreenhousePlant;
use App\Models\HarvestRecord;
use App\Models\PlantGrowthLog;
use App\Services\CareRecommendationService;
use App\Services\EnvironmentLogService;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class GreenhouseController extends Controller
{
    public function __construct(
        private readonly FileUploadService $fileUploadService,
        private readonly EnvironmentLogService $environmentLogService,
        private readonly CareRecommendationService $recommendationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $relations = ['user:id,nama,email,role', 'latestEnvironmentLog'];
        if ($request->boolean('with_plants')) {
            $relations[] = 'plants:id,greenhouse_id,name,photo,status';
        }

        $query = Greenhouse::with($relations)
            ->withCount([
                'plants',
                'plants as growing_plants_count' => fn ($q) => $q->where('status', 'growing'),
                'recommendations as unresolved_recommendations_count' => fn ($q) => $q->where('is_resolved', false),
            ])
            ->orderByDesc('id');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'success' => true,
            'greenhouses' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'location' => ['required', 'string', 'max:255'],
                'area_m2' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string'],
                'image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
                'target_temp_min' => ['nullable', 'numeric', 'min:0', 'max:60'],
                'target_temp_max' => ['nullable', 'numeric', 'min:0', 'max:60'],
                'target_humidity_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'target_humidity_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'target_ph_min' => ['nullable', 'numeric', 'min:0', 'max:14'],
                'target_ph_max' => ['nullable', 'numeric', 'min:0', 'max:14'],
            ],
            $this->greenhouseImageMessages()
        );

        $imagePath = $this->fileUploadService->uploadImage($request->file('image'), 'greenhouses');

        $user = $request->user();
        $greenhouse = Greenhouse::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'location' => $validated['location'],
            'area_m2' => $validated['area_m2'] ?? null,
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'target_temp_min' => $validated['target_temp_min'] ?? 20,
            'target_temp_max' => $validated['target_temp_max'] ?? 32,
            'target_humidity_min' => $validated['target_humidity_min'] ?? 55,
            'target_humidity_max' => $validated['target_humidity_max'] ?? 85,
            'target_ph_min' => $validated['target_ph_min'] ?? 5.5,
            'target_ph_max' => $validated['target_ph_max'] ?? 7.0,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Greenhouse berhasil ditambahkan.',
            'greenhouse' => $greenhouse,
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $id, [
            'user:id,nama,email',
            'plants' => fn ($q) => $q->with([
                'growthLogs' => fn ($g) => $g->latest('recorded_at'),
                'careSchedules' => fn ($s) => $s->orderBy('next_due_date'),
                'careLogs' => fn ($c) => $c->latest('performed_at'),
                'harvestRecords' => fn ($h) => $h->latest('scheduled_date'),
            ])->orderByDesc('id'),
            'environmentLogs' => fn ($q) => $q->latest('recorded_at')->limit(30),
            'recommendations' => fn ($q) => $q->with('plant:id,name')->orderBy('is_resolved')->latest(),
        ]);

        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        return response()->json([
            'success' => true,
            'greenhouse' => $greenhouse,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $id);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        $imageRule = empty($greenhouse->image)
            ? ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120']
            : ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'];

        $validated = $request->validate(
            [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'location' => ['sometimes', 'required', 'string', 'max:255'],
                'area_m2' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string'],
                'image' => $imageRule,
                'target_temp_min' => ['nullable', 'numeric', 'min:0', 'max:60'],
                'target_temp_max' => ['nullable', 'numeric', 'min:0', 'max:60'],
                'target_humidity_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'target_humidity_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'target_ph_min' => ['nullable', 'numeric', 'min:0', 'max:14'],
                'target_ph_max' => ['nullable', 'numeric', 'min:0', 'max:14'],
                'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            ],
            $this->greenhouseImageMessages()
        );

        if ($request->hasFile('image')) {
            $oldImage = $greenhouse->image;
            $validated['image'] = $this->fileUploadService->uploadImage($request->file('image'), 'greenhouses');
            $this->fileUploadService->deleteImage($oldImage);
        } else {
            unset($validated['image']);
        }

        $greenhouse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Greenhouse berhasil diperbarui.',
            'greenhouse' => $greenhouse->fresh(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $id, ['plants.growthLogs']);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        $photoPaths = $greenhouse->plants
            ->flatMap(fn ($plant) => array_merge([$plant->photo], $plant->growthLogs->pluck('photo')->all()))
            ->push($greenhouse->image)
            ->filter()
            ->unique()
            ->all();

        $greenhouse->delete();

        foreach ($photoPaths as $path) {
            $this->fileUploadService->deleteImage($path);
        }

        return response()->json([
            'success' => true,
            'message' => 'Greenhouse berhasil dihapus.',
        ]);
    }

    private function greenhouseImageMessages(): array
    {
        return [
            'image.required' => 'Gambar Unit Greenhouse wajib diunggah.',
            'image.image' => 'File gambar Unit Greenhouse harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar Unit Greenhouse harus JPEG, JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar Unit Greenhouse maksimal 5 MB.',
        ];
    }

    public function indexPlants(Request $request, int $greenhouseId): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $greenhouseId);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        $plants = $greenhouse->plants()
            ->with(['growthLogs' => fn ($q) => $q->latest('recorded_at'), 'careSchedules', 'harvestRecords'])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'plants' => $plants,
        ]);
    }

    public function storePlant(Request $request, int $greenhouseId): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $greenhouseId);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'variety' => ['nullable', 'string', 'max:255'],
            'planted_at' => ['required', 'date'],
            'estimated_harvest_at' => ['nullable', 'date'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['growing', 'ready_harvest', 'harvested', 'failed'])],
            'notes' => ['nullable', 'string'],
            'photo' => $request->hasFile('photo')
                ? ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $this->fileUploadService->uploadImage($request->file('photo'), 'greenhouse/plants')
            : ($validated['photo'] ?? null);

        $plant = GreenhousePlant::create([
            'greenhouse_id' => $greenhouse->id,
            'name' => $validated['name'],
            'variety' => $validated['variety'] ?? null,
            'planted_at' => $validated['planted_at'],
            'estimated_harvest_at' => $validated['estimated_harvest_at'] ?? null,
            'quantity' => $validated['quantity'] ?? 1,
            'status' => $validated['status'] ?? 'growing',
            'photo' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tanaman greenhouse berhasil ditambahkan.',
            'plant' => $plant,
        ], 201);
    }

    public function updatePlant(Request $request, int $plantId): JsonResponse
    {
        $plant = GreenhousePlant::with('greenhouse')->find($plantId);
        if (! $plant) {
            return response()->json(['success' => false, 'message' => 'Tanaman tidak ditemukan.'], 404);
        }

        if (! $this->canAccessGreenhouse($request->user(), $plant->greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'variety' => ['nullable', 'string', 'max:255'],
            'planted_at' => ['sometimes', 'date'],
            'estimated_harvest_at' => ['nullable', 'date'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['growing', 'ready_harvest', 'harvested', 'failed'])],
            'notes' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('photo')) {
            $request->validate(['photo' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120']]);
            $oldPhoto = $plant->photo;
            $validated['photo'] = $this->fileUploadService->uploadImage($request->file('photo'), 'greenhouse/plants');
            $this->fileUploadService->deleteImage($oldPhoto);
        }

        $plant->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data tanaman diperbarui.',
            'plant' => $plant->fresh(),
        ]);
    }

    public function destroyPlant(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId, ['growthLogs:id,plant_id,photo']);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        $photoPaths = collect([$plant->photo])
            ->merge($plant->growthLogs->pluck('photo'))
            ->filter()
            ->unique()
            ->all();

        $plant->delete();

        foreach ($photoPaths as $path) {
            $this->fileUploadService->deleteImage($path);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tanaman berhasil dihapus.',
        ]);
    }

    public function indexGrowthLogs(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        return response()->json([
            'success' => true,
            'growth_logs' => $plant->growthLogs()->latest('recorded_at')->get(),
        ]);
    }

    public function storeGrowthLog(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        $validated = $request->validate([
            'recorded_at' => ['nullable', 'date'],
            'height_cm' => ['nullable', 'numeric', 'min:0'],
            'leaf_count' => ['nullable', 'integer', 'min:0'],
            'condition' => ['required', Rule::in(['sehat', 'perlu_perhatian', 'sakit'])],
            'notes' => ['nullable', 'string'],
            'photo' => $request->hasFile('photo')
                ? ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ]);

        $photoPath = $request->hasFile('photo')
            ? $this->fileUploadService->uploadImage($request->file('photo'), 'greenhouse/growth')
            : ($validated['photo'] ?? null);

        $log = PlantGrowthLog::create([
            'plant_id' => $plant->id,
            'user_id' => $request->user()->id,
            'recorded_at' => $validated['recorded_at'] ?? now(),
            'height_cm' => $validated['height_cm'] ?? null,
            'leaf_count' => $validated['leaf_count'] ?? null,
            'condition' => $validated['condition'],
            'photo' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        $recommendation = $this->recommendationService->evaluateGrowth($plant, $log);

        return response()->json([
            'success' => true,
            'message' => 'Perkembangan tanaman berhasil dicatat.',
            'growth_log' => $log,
            'recommendation' => $recommendation,
        ], 201);
    }

    public function indexEnvironmentLogs(Request $request, int $greenhouseId): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $greenhouseId);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        return response()->json([
            'success' => true,
            'environment_logs' => $greenhouse->environmentLogs()->latest('recorded_at')->limit(50)->get(),
        ]);
    }

    public function storeEnvironmentLog(Request $request, int $greenhouseId): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $greenhouseId);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        $validated = $request->validate([
            'temperature_c' => ['required', 'numeric', 'min:-10', 'max:70'],
            'air_humidity_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'soil_moisture_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'soil_ph' => ['required', 'numeric', 'min:0', 'max:14'],
            'light_lux' => ['nullable', 'numeric', 'min:0'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $validated['source'] = 'manual';
        $result = $this->environmentLogService->record($greenhouse, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Data lingkungan berhasil dicatat.',
            'environment_log' => $result['log'],
            'recommendations_generated' => $result['recommendations'],
        ], 201);
    }

    /**
     * Future-ready IoT sensor ingestion endpoint using the exact same EnvironmentLogService pipeline.
     */
    public function ingestIotEnvironmentLog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'greenhouse_id' => ['required', 'integer', 'exists:greenhouses,id'],
            'device_code' => ['required', 'string', 'max:100'],
            'temperature_c' => ['required', 'numeric', 'min:-10', 'max:70'],
            'air_humidity_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'soil_moisture_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'soil_ph' => ['required', 'numeric', 'min:0', 'max:14'],
            'light_lux' => ['nullable', 'numeric', 'min:0'],
            'raw_payload' => ['nullable', 'array'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        $greenhouse = Greenhouse::findOrFail($validated['greenhouse_id']);
        if (! $this->canAccessGreenhouse($request->user(), $greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated['source'] = 'iot_sensor';
        $result = $this->environmentLogService->record($greenhouse, $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Data sensor IoT berhasil disimpan.',
            'environment_log' => $result['log'],
            'recommendations_generated' => $result['recommendations'],
        ], 201);
    }

    public function storeCareSchedule(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        $validated = $request->validate([
            'care_type' => ['required', Rule::in(['watering', 'fertilizing', 'pest_control', 'pruning'])],
            'title' => ['required', 'string', 'max:255'],
            'frequency_days' => ['required', 'integer', 'min:1', 'max:365'],
            'next_due_date' => ['required', 'date'],
            'dosage_notes' => ['nullable', 'string'],
        ]);

        $schedule = CareSchedule::create([
            'plant_id' => $plant->id,
            'care_type' => $validated['care_type'],
            'title' => $validated['title'],
            'frequency_days' => $validated['frequency_days'],
            'next_due_date' => $validated['next_due_date'],
            'dosage_notes' => $validated['dosage_notes'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal perawatan berhasil ditambahkan.',
            'schedule' => $schedule,
        ], 201);
    }

    public function storeCareLog(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        $validated = $request->validate([
            'care_schedule_id' => ['nullable', 'integer', 'exists:care_schedules,id'],
            'care_type' => ['required', Rule::in(['watering', 'fertilizing', 'pest_control', 'pruning'])],
            'performed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $performedAt = isset($validated['performed_at'])
            ? Carbon::parse($validated['performed_at'])
            : now();

        $careLog = CareLog::create([
            'plant_id' => $plant->id,
            'care_schedule_id' => $validated['care_schedule_id'] ?? null,
            'user_id' => $request->user()->id,
            'care_type' => $validated['care_type'],
            'performed_at' => $performedAt,
            'notes' => $validated['notes'] ?? null,
        ]);

        if (! empty($validated['care_schedule_id'])) {
            $schedule = CareSchedule::where('plant_id', $plant->id)->find($validated['care_schedule_id']);
            if ($schedule) {
                $schedule->update([
                    'next_due_date' => $performedAt->copy()->addDays($schedule->frequency_days)->toDateString(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Perawatan tanaman berhasil dicatat.',
            'care_log' => $careLog,
        ], 201);
    }

    public function indexCareLogs(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        return response()->json([
            'success' => true,
            'care_schedules' => $plant->careSchedules()->orderBy('next_due_date')->get(),
            'care_logs' => $plant->careLogs()->latest('performed_at')->get(),
        ]);
    }

    public function indexRecommendations(Request $request, int $greenhouseId): JsonResponse
    {
        $greenhouse = $this->findAccessibleGreenhouse($request, $greenhouseId);
        if ($greenhouse instanceof JsonResponse) {
            return $greenhouse;
        }

        return response()->json([
            'success' => true,
            'recommendations' => $greenhouse->recommendations()
                ->with('plant:id,name')
                ->orderBy('is_resolved')
                ->latest()
                ->get(),
        ]);
    }

    public function resolveRecommendation(Request $request, int $id): JsonResponse
    {
        $rec = CareRecommendation::with('greenhouse')->find($id);
        if (! $rec) {
            return response()->json(['success' => false, 'message' => 'Rekomendasi tidak ditemukan.'], 404);
        }

        if (! $this->canAccessGreenhouse($request->user(), $rec->greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $rec->update([
            'is_resolved' => true,
            'resolved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi ditandai sudah ditangani.',
            'recommendation' => $rec->fresh(),
        ]);
    }

    public function storeHarvest(Request $request, int $plantId): JsonResponse
    {
        $plant = $this->findAccessiblePlant($request, $plantId);
        if ($plant instanceof JsonResponse) {
            return $plant;
        }

        $validated = $request->validate([
            'scheduled_date' => ['required', 'date'],
            'harvested_at' => ['nullable', 'date'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'quality_grade' => ['required', Rule::in(['A', 'B', 'C'])],
            'status' => ['sometimes', Rule::in(['scheduled', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string'],
        ]);

        $status = $validated['status'] ?? (! empty($validated['harvested_at']) ? 'completed' : 'scheduled');

        $harvest = HarvestRecord::create([
            'plant_id' => $plant->id,
            'user_id' => $request->user()->id,
            'scheduled_date' => $validated['scheduled_date'],
            'harvested_at' => $validated['harvested_at'] ?? ($status === 'completed' ? now()->toDateString() : null),
            'quantity' => $validated['quantity'],
            'unit' => $validated['unit'],
            'quality_grade' => $validated['quality_grade'],
            'status' => $status,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($status === 'completed') {
            $plant->update(['status' => 'harvested']);
        } elseif ($status === 'scheduled' && $plant->status === 'growing') {
            $plant->update(['status' => 'ready_harvest']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil disimpan.',
            'harvest' => $harvest,
        ], 201);
    }

    public function updateHarvest(Request $request, int $harvestId): JsonResponse
    {
        $harvest = HarvestRecord::with('plant.greenhouse')->find($harvestId);
        if (! $harvest) {
            return response()->json(['success' => false, 'message' => 'Catatan panen tidak ditemukan.'], 404);
        }

        if (! $this->canAccessGreenhouse($request->user(), $harvest->plant->greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'scheduled_date' => ['sometimes', 'date'],
            'harvested_at' => ['nullable', 'date'],
            'quantity' => ['sometimes', 'numeric', 'min:0'],
            'unit' => ['sometimes', 'string', 'max:30'],
            'quality_grade' => ['sometimes', Rule::in(['A', 'B', 'C'])],
            'status' => ['sometimes', Rule::in(['scheduled', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string'],
        ]);

        if (($validated['status'] ?? null) === 'completed' && empty($validated['harvested_at']) && ! $harvest->harvested_at) {
            $validated['harvested_at'] = now()->toDateString();
        }

        $harvest->update($validated);

        if ($harvest->status === 'completed') {
            $harvest->plant->update(['status' => 'harvested']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil diperbarui.',
            'harvest' => $harvest->fresh(),
        ]);
    }

    private function findAccessibleGreenhouse(Request $request, int $greenhouseId, array $with = []): Greenhouse|JsonResponse
    {
        $greenhouse = empty($with)
            ? Greenhouse::find($greenhouseId)
            : Greenhouse::with($with)->find($greenhouseId);

        if (! $greenhouse) {
            return response()->json(['success' => false, 'message' => 'Greenhouse tidak ditemukan.'], 404);
        }

        if (! $this->canAccessGreenhouse($request->user(), $greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return $greenhouse;
    }

    private function findAccessiblePlant(Request $request, int $plantId, array $with = []): GreenhousePlant|JsonResponse
    {
        $plant = GreenhousePlant::with(array_merge(['greenhouse'], $with))->find($plantId);
        if (! $plant) {
            return response()->json(['success' => false, 'message' => 'Tanaman tidak ditemukan.'], 404);
        }

        if (! $this->canAccessGreenhouse($request->user(), $plant->greenhouse)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return $plant;
    }

    private function canAccessGreenhouse($user, Greenhouse $greenhouse): bool
    {
        return $user->isAdmin() || $greenhouse->user_id === $user->id;
    }
}

