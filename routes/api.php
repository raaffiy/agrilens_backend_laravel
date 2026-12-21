<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DiscussionController;
use App\Http\Controllers\Api\GreenhouseController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

// Health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
    ]);
});

// Public Authentication
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Public Educational Modules, News & Forum Read
Route::prefix('modules')->group(function () {
    Route::get('/', [ModuleController::class, 'index']);
    Route::get('/category/{category}', [ModuleController::class, 'byCategory']);
    Route::get('/{id}', [ModuleController::class, 'show'])->whereNumber('id');
});

Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'index']);
    Route::get('/{id}', [NewsController::class, 'show'])->whereNumber('id');
});

Route::prefix('discussions')->group(function () {
    Route::get('/', [DiscussionController::class, 'index']);
    Route::post('/', [DiscussionController::class, 'store']);
});

// Public AI Camera
Route::post('/analyze-image', [AiController::class, 'analyzeImage']);
Route::post('/ai/analyze-plant', [AiController::class, 'analyzePlant']);
Route::post('/ai/recommend-soil-plants', [AiController::class, 'recommendSoilPlants']);

// Public Plant Marketplace Catalog & Store Profiles
Route::prefix('marketplace')->group(function () {
    Route::get('/products', [MarketplaceController::class, 'products']);
    Route::get('/products/{id}', [MarketplaceController::class, 'productDetail'])->whereNumber('id');
    Route::get('/sellers', [MarketplaceController::class, 'sellers']);
    Route::get('/sellers/{slugOrId}', [MarketplaceController::class, 'sellerDetail']);
});

// Authenticated Routes (All Roles: admin, seller, buyer)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('/update-password', [AuthController::class, 'updatePassword']);

    Route::get('/ai/diagnoses', [AiController::class, 'diagnoses']);

    // Buyer Only Orders (Checkout COD via Gate 1-4 & Order Monitoring)
    Route::middleware('role:buyer')->group(function () {
        Route::get('/orders', [OrderController::class, 'buyerOrders']);
        Route::post('/orders', [OrderController::class, 'checkout']);
        Route::patch('/orders/{id}/cancel', [OrderController::class, 'cancelByBuyer'])->whereNumber('id');
    });

    // Seller Verification Application Routes (accessible before Admin approval)
    Route::middleware('role:seller')->group(function () {
        Route::get('/seller/application', [AuthController::class, 'sellerApplication']);
        Route::post('/seller/application', [AuthController::class, 'resubmitSellerApplication']);
    });

    // Verified Seller Routes: Greenhouse Management + Seller Store/Products/Orders
    Route::middleware(['role:seller', 'seller.verified'])->group(function () {
        // Greenhouse Management System (Non-IoT Manual + IoT-Ready)
        Route::get('/greenhouses', [GreenhouseController::class, 'index']);
        Route::post('/greenhouses', [GreenhouseController::class, 'store']);
        Route::get('/greenhouses/{id}', [GreenhouseController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'post'], '/greenhouses/{id}', [GreenhouseController::class, 'update'])->whereNumber('id');
        Route::delete('/greenhouses/{id}', [GreenhouseController::class, 'destroy'])->whereNumber('id');

        Route::get('/greenhouses/{greenhouseId}/plants', [GreenhouseController::class, 'indexPlants'])->whereNumber('greenhouseId');
        Route::post('/greenhouses/{greenhouseId}/plants', [GreenhouseController::class, 'storePlant'])->whereNumber('greenhouseId');
        Route::match(['put', 'post'], '/plants/{plantId}', [GreenhouseController::class, 'updatePlant'])->whereNumber('plantId');
        Route::delete('/plants/{plantId}', [GreenhouseController::class, 'destroyPlant'])->whereNumber('plantId');

        Route::get('/plants/{plantId}/growth-logs', [GreenhouseController::class, 'indexGrowthLogs'])->whereNumber('plantId');
        Route::post('/plants/{plantId}/growth-logs', [GreenhouseController::class, 'storeGrowthLog'])->whereNumber('plantId');

        Route::get('/greenhouses/{greenhouseId}/environment-logs', [GreenhouseController::class, 'indexEnvironmentLogs'])->whereNumber('greenhouseId');
        Route::post('/greenhouses/{greenhouseId}/environment-logs', [GreenhouseController::class, 'storeEnvironmentLog'])->whereNumber('greenhouseId');
        Route::post('/iot/environment-logs', [GreenhouseController::class, 'ingestIotEnvironmentLog']);

        Route::get('/plants/{plantId}/care-logs', [GreenhouseController::class, 'indexCareLogs'])->whereNumber('plantId');
        Route::post('/plants/{plantId}/care-schedules', [GreenhouseController::class, 'storeCareSchedule'])->whereNumber('plantId');
        Route::post('/plants/{plantId}/care-logs', [GreenhouseController::class, 'storeCareLog'])->whereNumber('plantId');

        Route::get('/greenhouses/{greenhouseId}/recommendations', [GreenhouseController::class, 'indexRecommendations'])->whereNumber('greenhouseId');
        Route::patch('/recommendations/{id}/resolve', [GreenhouseController::class, 'resolveRecommendation'])->whereNumber('id');

        Route::post('/plants/{plantId}/harvests', [GreenhouseController::class, 'storeHarvest'])->whereNumber('plantId');
        Route::patch('/harvests/{harvestId}', [GreenhouseController::class, 'updateHarvest'])->whereNumber('harvestId');

        // Seller Store, Products & Orders
        Route::prefix('seller')->group(function () {
            Route::get('/profile', [MarketplaceController::class, 'myProfile']);
            Route::match(['put', 'post'], '/profile', [MarketplaceController::class, 'updateProfile']);
            Route::get('/products', [MarketplaceController::class, 'myProducts']);
            Route::post('/products', [MarketplaceController::class, 'storeProduct']);
            Route::match(['put', 'post'], '/products/{id}', [MarketplaceController::class, 'updateProduct'])->whereNumber('id');
            Route::delete('/products/{id}', [MarketplaceController::class, 'destroyProduct'])->whereNumber('id');
            Route::get('/orders', [OrderController::class, 'sellerOrders']);
            Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])->whereNumber('id');
        });
    });

    // Admin Only Routes
    Route::middleware('role:admin')->group(function () {
        // Legacy CMS Write Routes
        Route::post('/modules', [ModuleController::class, 'store']);
        Route::match(['put', 'post'], '/modules/{id}', [ModuleController::class, 'update'])->whereNumber('id');
        Route::delete('/modules/{id}', [ModuleController::class, 'destroy'])->whereNumber('id');

        Route::post('/news', [NewsController::class, 'store']);
        Route::match(['put', 'post'], '/news/{id}', [NewsController::class, 'update'])->whereNumber('id');
        Route::delete('/news/{id}', [NewsController::class, 'destroy'])->whereNumber('id');

        Route::put('/discussions/{id}', [DiscussionController::class, 'update'])->whereNumber('id');
        Route::delete('/discussions/{id}', [DiscussionController::class, 'destroy'])->whereNumber('id');

        // Admin Platform Management (Users, Seller Verification, CMS)
        Route::prefix('admin')->group(function () {
            Route::get('/overview', [AdminController::class, 'overview']);
            Route::get('/users', [AdminController::class, 'users']);
            Route::patch('/users/{id}', [AdminController::class, 'updateUser'])->whereNumber('id');
            Route::patch('/users/{id}/verify-seller', [AdminController::class, 'verifySeller'])->whereNumber('id');
        });
    });
});
