<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Models\GreenhousePlant;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MarketplaceController extends Controller
{
    use PaginatesQueries;

    public function __construct(
        private readonly FileUploadService $fileUploadService
    ) {
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::with([
            'seller:id,user_id,store_name,slug,phone,logo,supported_gates,verification_status',
            'greenhousePlant:id,name,variety,planted_at,status',
        ])
            ->where('is_active', true)
            ->whereHas('seller', function ($sq) {
                $sq->where('verification_status', 'approved')
                    ->whereHas('user', fn ($uq) => $uq->where('role', 'seller')->where('is_active', true));
            })
            ->orderByDesc('id');

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('seller_id')) {
            $query->where('seller_id', (int) $request->input('seller_id'));
        }

        if ($request->filled('search')) {
            $search = '%' . trim((string) $request->input('search')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('description', 'like', $search)
                    ->orWhere('category', 'like', $search);
            });
        }

        return response()->json($this->paginatedPayload($query, $request, 'products', 16));
    }

    public function productDetail(int $id): JsonResponse
    {
        $product = Product::with([
            'seller:id,user_id,store_name,slug,bio,phone,address,logo,supported_gates,verification_status',
            'greenhousePlant.greenhouse:id,name,location',
        ])
            ->whereHas('seller', fn ($sq) => $sq->where('verification_status', 'approved'))
            ->find($id);

        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'product' => $product,
        ]);
    }

    public function sellers(Request $request): JsonResponse
    {
        $query = SellerProfile::with('user:id,nama')
            ->where('verification_status', 'approved')
            ->whereHas('user', fn ($uq) => $uq->where('role', 'seller')->where('is_active', true))
            ->withCount(['products as active_products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('store_name');

        return response()->json($this->paginatedPayload($query, $request, 'sellers', 16));
    }

    public function sellerDetail(string $slugOrId): JsonResponse
    {
        $seller = SellerProfile::with([
            'user:id,nama',
            'products' => fn ($q) => $q->where('is_active', true)->orderByDesc('id'),
        ])
            ->where('verification_status', 'approved')
            ->where('slug', $slugOrId)
            ->orWhere('id', is_numeric($slugOrId) ? (int) $slugOrId : 0)
            ->first();

        if (! $seller) {
            return response()->json(['success' => false, 'message' => 'Toko penjual tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'seller' => $seller,
        ]);
    }

    public function myProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = SellerProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => "Kebun {$user->nama}",
                'slug' => Str::slug("kebun-{$user->nama}-{$user->id}"),
                'bio' => 'Menyediakan tanaman hasil budidaya greenhouse sehat dan berkualitas.',
                'phone' => $user->phone,
                'supported_gates' => ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
            ]
        );

        return response()->json([
            'success' => true,
            'seller_profile' => $profile,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = SellerProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => "Kebun {$user->nama}",
                'slug' => Str::slug("kebun-{$user->nama}-{$user->id}"),
                'supported_gates' => ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
            ]
        );

        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'supported_gates' => ['nullable', 'array'],
            'supported_gates.*' => ['string', 'in:gate_1,gate_2,gate_3,gate_4'],
        ]);

        if ($request->hasFile('logo')) {
            $request->validate(['logo' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120']]);
            $oldLogo = $profile->logo;
            $validated['logo'] = $this->fileUploadService->uploadImage($request->file('logo'), 'marketplace/stores');
            $this->fileUploadService->deleteImage($oldLogo);
        }

        $resolvedPhone = array_key_exists('phone', $validated) && $validated['phone'] !== null
            ? $validated['phone']
            : ($user->phone ?? $profile->phone);

        if ($resolvedPhone !== $user->phone) {
            $user->update(['phone' => $resolvedPhone]);
        }

        $profile->update([
            'store_name' => $validated['store_name'],
            'slug' => Str::slug($validated['store_name']) . '-' . $user->id,
            'bio' => $validated['bio'] ?? $profile->bio,
            'phone' => $resolvedPhone,
            'address' => $validated['address'] ?? $profile->address,
            'logo' => $validated['logo'] ?? $profile->logo,
            'supported_gates' => $validated['supported_gates'] ?? $profile->supported_gates ?? ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil toko berhasil diperbarui.',
            'seller_profile' => $profile->fresh(),
        ]);
    }

    public function myProducts(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = SellerProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            return response()->json(['success' => true, 'products' => []]);
        }

        $products = Product::with('greenhousePlant:id,name,variety,status')
            ->where('seller_id', $profile->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = SellerProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => "Kebun {$user->nama}",
                'slug' => Str::slug("kebun-{$user->nama}-{$user->id}"),
                'supported_gates' => ['gate_1', 'gate_2', 'gate_3', 'gate_4'],
            ]
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string'],
            'price' => ['required', 'integer', 'min:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'greenhouse_plant_id' => ['nullable', 'integer', 'exists:greenhouse_plants,id'],
            'is_active' => ['nullable', 'boolean'],
            'image' => $request->hasFile('image')
                ? ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ]);

        if (! empty($validated['greenhouse_plant_id'])) {
            $plant = GreenhousePlant::with('greenhouse')->find($validated['greenhouse_plant_id']);
            if (! $plant || (! $user->isAdmin() && $plant->greenhouse->user_id !== $user->id)) {
                return response()->json(['success' => false, 'message' => 'Tanaman greenhouse tidak valid.'], 422);
            }
        }

        $imagePath = $request->hasFile('image')
            ? $this->fileUploadService->uploadImage($request->file('image'), 'marketplace/products')
            : ($validated['image'] ?? null);

        $product = Product::create([
            'seller_id' => $profile->id,
            'greenhouse_plant_id' => $validated['greenhouse_plant_id'] ?? null,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'unit' => $validated['unit'] ?? 'pot',
            'image' => $imagePath,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Produk tanaman berhasil ditambahkan.',
            'product' => $product->load('greenhousePlant:id,name,variety,status'),
        ], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $product = Product::with('seller')->find($id);

        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        if (! $user->isAdmin() && $product->seller->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['sometimes', 'required', 'string'],
            'price' => ['sometimes', 'required', 'integer', 'min:100'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'greenhouse_plant_id' => ['nullable', 'integer', 'exists:greenhouse_plants,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $request->validate(['image' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120']]);
            $oldImage = $product->image;
            $validated['image'] = $this->fileUploadService->uploadImage($request->file('image'), 'marketplace/products');
            $this->fileUploadService->deleteImage($oldImage);
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Produk tanaman berhasil diperbarui.',
            'product' => $product->fresh('greenhousePlant:id,name,variety,status'),
        ]);
    }

    public function destroyProduct(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $product = Product::with('seller')->find($id);

        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        if (! $user->isAdmin() && $product->seller->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $oldImage = $product->image;
        $product->delete();
        $this->fileUploadService->deleteImage($oldImage);

        return response()->json([
            'success' => true,
            'message' => 'Produk tanaman berhasil dihapus.',
        ]);
    }
}

