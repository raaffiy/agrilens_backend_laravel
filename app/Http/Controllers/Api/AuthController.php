<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(
        private readonly FileUploadService $fileUploadService
    ) {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak ditemukan',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan oleh admin.',
            ], 403);
        }

        if (! Hash::check($request->validated('password'), $this->normalizeBcryptHash($user->password))) {
            return response()->json([
                'success' => false,
                'message' => 'Password salah',
            ], 401);
        }

        $user->load('sellerProfile');
        $token = $user->createToken('agrilens-spa')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = $validated['role'] ?? 'buyer';

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        if ($role === 'seller') {
            $storeName = trim((string) ($validated['store_name'] ?? '')) ?: "Kebun {$user->nama}";
            $logoPath = $request->hasFile('logo')
                ? $this->fileUploadService->uploadImage($request->file('logo'), 'marketplace/stores')
                : null;

            SellerProfile::create([
                'user_id' => $user->id,
                'store_name' => $storeName,
                'slug' => Str::slug($storeName) . '-' . $user->id,
                'bio' => $validated['bio'] ?? null,
                'phone' => $validated['phone'] ?? $user->phone,
                'address' => $validated['address'] ?? null,
                'logo' => $logoPath,
                'supported_gates' => ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
                'verification_status' => 'pending',
                'rejection_reason' => null,
            ]);
        }

        $user->load('sellerProfile');
        $token = $user->createToken('agrilens-spa')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $role === 'seller'
                ? 'Pengajuan akun Seller berhasil dikirim dan sedang menunggu verifikasi Admin.'
                : 'Registrasi berhasil',
            'token' => $token,
            'userId' => $user->id,
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function sellerApplication(Request $request): JsonResponse
    {
        $user = $request->user()->load('sellerProfile');

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
            'seller_profile' => $user->sellerProfile,
        ]);
    }

    public function resubmitSellerApplication(Request $request): JsonResponse
    {
        $user = $request->user()->load('sellerProfile');
        $profile = $user->sellerProfile;

        if ($user->role !== 'seller' || ! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan akun Seller tidak ditemukan.',
            ], 404);
        }

        if ($profile->verification_status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Seller Anda sudah disetujui oleh Admin.',
            ], 422);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'store_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'bio' => ['required', 'string', 'max:2000'],
            'logo' => [$profile->logo ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'store_name.required' => 'Nama toko wajib diisi.',
            'address.required' => 'Alamat greenhouse / toko wajib diisi.',
            'bio.required' => 'Biografi atau deskripsi toko wajib diisi.',
            'logo.required' => 'Logo / foto toko wajib diunggah.',
        ]);

        $logoPath = $profile->logo;
        if ($request->hasFile('logo')) {
            $oldLogo = $profile->logo;
            $logoPath = $this->fileUploadService->uploadImage($request->file('logo'), 'marketplace/stores');
            $this->fileUploadService->deleteImage($oldLogo);
        }

        $user->update([
            'nama' => $validated['nama'],
            'phone' => $validated['phone'],
        ]);

        $profile->update([
            'store_name' => $validated['store_name'],
            'slug' => Str::slug($validated['store_name']) . '-' . $user->id,
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'bio' => $validated['bio'],
            'logo' => $logoPath,
            'verification_status' => 'pending',
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan ulang akun Seller berhasil dikirim dan menunggu verifikasi Admin.',
            'user' => $this->formatUser($user->fresh('sellerProfile')),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('sellerProfile');

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        if (! $user) {
            $user = User::where('email', $validated['email'] ?? '')->firstOrFail();
        }

        $user->update([
            'nama' => $validated['nama'],
            'phone' => $validated['phone'] ?? $user->phone,
        ]);

        if ($user->role === 'seller' && $user->sellerProfile) {
            $user->sellerProfile->update([
                'phone' => $user->phone,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'user' => $this->formatUser($user->fresh('sellerProfile')),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        if (! $user) {
            $user = User::where('email', $validated['email'] ?? '')->firstOrFail();
        }

        if (! Hash::check($validated['old_password'], $this->normalizeBcryptHash($user->password))) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui',
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'nama' => $user->nama,
            'email' => $user->email,
            'role' => $user->role ?? 'buyer',
            'phone' => $user->phone,
            'avatar' => $user->avatar,
            'is_active' => (bool) $user->is_active,
            'seller_profile' => $user->relationLoaded('sellerProfile') ? $user->sellerProfile : null,
        ];
    }

    private function normalizeBcryptHash(string $hash): string
    {
        if (str_starts_with($hash, '$2b$') || str_starts_with($hash, '$2a$')) {
            return '$2y$' . substr($hash, 4);
        }

        return $hash;
    }
}
