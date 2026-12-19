<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return response()->json([
        'name' => 'AgriLens API',
        'version' => '1.0.0',
        'status' => 'running',
    ]);
});

$serveUploadedFile = function (string $path) {
    $cleanPath = 'uploads/' . ltrim(str_replace('..', '', $path), '/');
    abort_unless(Storage::disk('public')->exists($cleanPath), 404);

    return Storage::disk('public')->response($cleanPath);
};

Route::get('/uploads/{path}', $serveUploadedFile)->where('path', '.*');
Route::get('/admin/uploads/{path}', $serveUploadedFile)->where('path', '.*');
