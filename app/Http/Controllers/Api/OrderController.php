<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PaginatesQueries;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderController extends Controller
{
    use PaginatesQueries;

    public function buyerOrders(Request $request): JsonResponse
    {
        if (! $request->user()->isBuyer()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya akun Buyer yang dapat mengakses daftar pesanan pembelian.',
            ], 403);
        }

        $query = Order::with(['seller:id,store_name,slug,phone', 'items'])
            ->where('buyer_id', $request->user()->id)
            ->orderByDesc('id');

        return response()->json($this->paginatedPayload($query, $request, 'orders'));
    }

    public function checkout(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isBuyer()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya akun Buyer yang diperbolehkan melakukan pembelian atau checkout.',
            ], 403);
        }

        $validated = $request->validate([
            'seller_id' => ['required', 'integer', 'exists:seller_profiles,id'],
            'gate_code' => ['required', Rule::in(Order::GATES)],
            'meetup_note' => ['nullable', 'string', 'max:255'],
            'buyer_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $seller = SellerProfile::with('user:id,is_active')->findOrFail($validated['seller_id']);

        if ($seller->verification_status !== 'approved' || ($seller->user && ! $seller->user->is_active)) {
            return response()->json([
                'success' => false,
                'message' => 'Toko penjual belum terverifikasi atau sedang tidak aktif.',
            ], 422);
        }

        if ($seller->user_id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat membeli produk dari toko Anda sendiri.',
            ], 422);
        }

        try {
            $order = DB::transaction(function () use ($validated, $user, $seller) {
                $totalAmount = 0;
                $orderItemsData = [];

                $productIds = collect($validated['items'])->pluck('product_id')->unique()->values();
                $products = Product::whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($validated['items'] as $line) {
                    $product = $products->get($line['product_id']);
                    if (! $product || $product->seller_id !== $seller->id || ! $product->is_active) {
                        throw new RuntimeException('Produk tidak tersedia di toko yang dipilih.');
                    }

                    if ($product->stock < $line['quantity']) {
                        throw new RuntimeException("Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).");
                    }

                    $product->decrement('stock', $line['quantity']);

                    $subtotal = $product->price * $line['quantity'];
                    $totalAmount += $subtotal;

                    $orderItemsData[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'price' => $product->price,
                        'quantity' => $line['quantity'],
                        'subtotal' => $subtotal,
                    ];
                }

                $gateNum = str_replace('gate_', 'G', $validated['gate_code']);
                $order = Order::create([
                    'order_code' => 'AGL-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5)),
                    'buyer_id' => $user->id,
                    'seller_id' => $seller->id,
                    'gate_code' => $validated['gate_code'],
                    'meetup_note' => $validated['meetup_note'] ?? null,
                    'pickup_code' => strtoupper($gateNum) . '-' . Str::upper(Str::random(4)),
                    'payment_method' => 'cod',
                    'payment_status' => 'unpaid',
                    'buyer_phone' => $validated['buyer_phone'],
                    'total_amount' => $totalAmount,
                    'status' => 'pending',
                    'notes' => $validated['notes'] ?? null,
                ]);

                $order->items()->createMany($orderItemsData);

                return $order->load(['seller:id,store_name,slug,phone', 'items']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesanan COD berhasil dibuat. Silakan pantau kesiapan Seller di lokasi Gate pilihan Anda.',
                'order' => $order,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancelByBuyer(Request $request, int $id): JsonResponse
    {
        if (! $request->user()->isBuyer()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya akun Buyer yang dapat membatalkan pesanan pembeli.',
            ], 403);
        }

        $order = Order::with('items')->find($id);
        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ($order->buyer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan hanya bisa dibatalkan oleh pembeli saat status masih menunggu konfirmasi.',
            ], 422);
        }

        $this->cancelAndRestoreStock($order);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.',
            'order' => $order->fresh(['seller:id,store_name,slug,phone', 'items']),
        ]);
    }

    public function sellerOrders(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = SellerProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            return response()->json(['success' => true, 'orders' => []]);
        }

        $query = Order::with(['buyer:id,nama,email,phone', 'items'])
            ->where('seller_id', $profile->id)
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('gate_code')) {
            $query->where('gate_code', $request->input('gate_code'));
        }

        return response()->json($this->paginatedPayload($query, $request, 'orders'));
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'preparing', 'ready_at_gate', 'completed', 'cancelled'])],
        ]);

        $user = $request->user();
        $order = Order::with(['seller', 'items'])->find($id);

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if (! $user->isAdmin() && $order->seller->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if (in_array($order->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status pesanan yang sudah selesai atau dibatalkan tidak dapat diubah.',
            ], 422);
        }

        $nextStatus = $validated['status'];

        if ($nextStatus === 'cancelled') {
            $this->cancelAndRestoreStock($order);
        } else {
            $updates = ['status' => $nextStatus];
            if ($nextStatus === 'completed') {
                $updates['payment_status'] = 'paid';
                $updates['completed_at'] = now();
            }
            $order->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => "Status pesanan diperbarui menjadi {$nextStatus}.",
            'order' => $order->fresh(['buyer:id,nama,email,phone', 'seller:id,store_name,slug,phone', 'items']),
        ]);
    }

    private function cancelAndRestoreStock(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::lockForUpdate()->with('items')->findOrFail($order->id);
            if ($lockedOrder->status === 'cancelled') {
                return;
            }

            foreach ($lockedOrder->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                }
            }

            $lockedOrder->update(['status' => 'cancelled']);
        });
    }
}

