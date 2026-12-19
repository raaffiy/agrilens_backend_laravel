<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DiscussionController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\NewsController;
use Illuminate\Support\Facades\Route;

// Health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
    ]);
});

// Authentication & Admin Profile
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/update-profile', [AuthController::class, 'updateProfile']);
Route::post('/update-password', [AuthController::class, 'updatePassword']);

// E-Learning Modules
Route::prefix('modules')->group(function () {
    Route::get('/', [ModuleController::class, 'index']);
    Route::get('/category/{category}', [ModuleController::class, 'byCategory']);
    Route::get('/{id}', [ModuleController::class, 'show'])->whereNumber('id');
    Route::post('/', [ModuleController::class, 'store']);
    Route::match(['put', 'post'], '/{id}', [ModuleController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [ModuleController::class, 'destroy'])->whereNumber('id');
});

// Agricultural News
Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'index']);
    Route::get('/{id}', [NewsController::class, 'show'])->whereNumber('id');
    Route::post('/', [NewsController::class, 'store']);
    Route::match(['put', 'post'], '/{id}', [NewsController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [NewsController::class, 'destroy'])->whereNumber('id');
});

// Forum Discussions
Route::prefix('discussions')->group(function () {
    Route::get('/', [DiscussionController::class, 'index']);
    Route::post('/', [DiscussionController::class, 'store']);
    Route::put('/{id}', [DiscussionController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [DiscussionController::class, 'destroy'])->whereNumber('id');
});

// AI Features (Plant/Soil Vision Analysis & Quiz Generator)
Route::post('/analyze-image', [AiController::class, 'analyzeImage']);
Route::get('/generate-quiz', [AiController::class, 'generateQuiz']);
