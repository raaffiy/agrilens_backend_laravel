<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        if ($user->role !== 'seller') {
            return response()->json([
                'success' => false,
                'message' => 'Fitur ini khusus untuk akun Seller.',
            ], 403);
        }

        $profile = $user->sellerProfile;

        if (! $profile || $profile->verification_status !== 'approved') {
            $status = $profile?->verification_status ?? 'pending';
            $message = $status === 'rejected'
                ? 'Pengajuan akun Seller Anda ditolak. Silakan perbaiki data pengajuan Anda terlebih dahulu.'
                : 'Akun Seller Anda masih menunggu verifikasi Admin dan belum dapat mengakses dashboard Seller.';

            return response()->json([
                'success' => false,
                'verification_status' => $status,
                'message' => $message,
            ], 403);
        }

        return $next($request);
    }
}

