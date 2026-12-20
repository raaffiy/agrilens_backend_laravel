<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Module;
use App\Models\News;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    use PaginatesQueries;

    public function overview(): JsonResponse
    {
        $usersByRole = User::selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $sellerStatusCounts = SellerProfile::selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        return response()->json([
            'success' => true,
            'stats' => [
                'users_total' => (int) $usersByRole->sum(),
                'users_admin' => (int) ($usersByRole->get('admin') ?? 0),
                'users_seller' => (int) ($usersByRole->get('seller') ?? 0),
                'users_buyer' => (int) ($usersByRole->get('buyer') ?? 0),
                'seller_pending_count' => (int) ($sellerStatusCounts->get('pending') ?? 0),
                'seller_approved_count' => (int) ($sellerStatusCounts->get('approved') ?? 0),
                'seller_rejected_count' => (int) ($sellerStatusCounts->get('rejected') ?? 0),
                'modules_total' => Module::count(),
                'news_total' => News::count(),
                'discussions_total' => Discussion::count(),
            ],
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $query = User::with('sellerProfile:id,user_id,store_name,slug,bio,phone,address,logo,verification_status,rejection_reason,verified_at')
            ->orderByDesc('id');

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('seller_status')) {
            $status = (string) $request->input('seller_status');
            $query->where('role', 'seller')
                ->whereHas('sellerProfile', fn ($q) => $q->where('verification_status', $status));
        }

        if ($request->filled('search')) {
            $s = '%' . trim((string) $request->input('search')) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('nama', 'like', $s)
                    ->orWhere('email', 'like', $s)
                    ->orWhereHas('sellerProfile', fn ($sp) => $sp->where('store_name', 'like', $s));
            });
        }

        return response()->json($this->paginatedPayload($query, $request, 'users', 15));
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $target = User::find($id);
        if (! $target) {
            return response()->json(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['admin', 'seller', 'buyer'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($target->id === $request->user()->id && isset($validated['is_active']) && $validated['is_active'] === false) {
            return response()->json(['success' => false, 'message' => 'Admin tidak dapat menonaktifkan akun sendiri.'], 422);
        }

        $target->update($validated);

        if ($target->role === 'seller') {
            SellerProfile::firstOrCreate(
                ['user_id' => $target->id],
                [
                    'store_name' => "Kebun {$target->nama}",
                    'slug' => Str::slug("kebun-{$target->nama}-{$target->id}"),
                    'phone' => $target->phone,
                    'supported_gates' => ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                    'verified_by' => $request->user()->id,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pengguna berhasil diperbarui.',
            'user' => $target->fresh('sellerProfile:id,user_id,store_name,slug,bio,phone,address,logo,verification_status,rejection_reason,verified_at'),
        ]);
    }

    public function verifySeller(Request $request, int $id): JsonResponse
    {
        $target = User::with('sellerProfile')->find($id);
        if (! $target || $target->role !== 'seller' || ! $target->sellerProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan akun Seller tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'rejection_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === 'rejected'),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi saat menolak pengajuan Seller.',
        ]);

        $status = $validated['status'];
        $profile = $target->sellerProfile;

        $profile->update([
            'verification_status' => $status,
            'rejection_reason' => $status === 'rejected' ? trim((string) $validated['rejection_reason']) : null,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);

        if ($status === 'approved' && ! $target->is_active) {
            $target->update(['is_active' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => $status === 'approved'
                ? 'Pengajuan akun Seller disetujui.'
                : 'Pengajuan akun Seller ditolak.',
            'user' => $target->fresh('sellerProfile:id,user_id,store_name,slug,bio,phone,address,logo,verification_status,rejection_reason,verified_at'),
        ]);
    }
}
