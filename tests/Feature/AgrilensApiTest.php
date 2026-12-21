<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Module;
use App\Models\News;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgrilensApiTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedSeller(array $attributes = []): User
    {
        $seller = User::factory()->create(array_merge(['role' => 'seller'], $attributes));
        SellerProfile::create([
            'user_id' => $seller->id,
            'store_name' => "Kebun {$seller->nama}",
            'slug' => Str::slug("kebun-{$seller->nama}-{$seller->id}"),
            'bio' => 'Toko greenhouse terverifikasi.',
            'phone' => $seller->phone ?? '081200009999',
            'address' => 'Kawasan Telkom University',
            'supported_gates' => Order::GATES,
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);

        return $seller->fresh('sellerProfile');
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'app' => 'AgriLens',
            ]);
    }

    public function test_auth_register_login_me_logout_update_profile_and_password_flow(): void
    {
        Storage::fake('public');

        // Seller registration requires all 7 fields + password
        $this->postJson('/api/register', [
            'nama' => 'Petani Maju',
            'email' => 'incomplete@agrilens.test',
            'password' => 'password123',
            'role' => 'seller',
            'store_name' => 'Kebun Belum Lengkap',
        ])->assertStatus(422);

        $registerRes = $this->post('/api/register', [
            'nama' => 'Petani Maju',
            'email' => 'petani@agrilens.test',
            'password' => 'password123',
            'role' => 'seller',
            'phone' => '081234567890',
            'store_name' => 'Kebun Petani Maju',
            'address' => 'Jl. Greenhouse No. 1',
            'bio' => 'Menjual bibit dan sayuran organik greenhouse.',
            'logo' => UploadedFile::fake()->image('store-logo.png'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJson(['success' => true])
            ->assertJsonPath('user.role', 'seller')
            ->assertJsonPath('user.seller_profile.verification_status', 'pending');

        $this->assertNotEmpty($registerRes->json('token'));

        // Unapproved seller cannot access seller operational routes or appear in public marketplace
        $this->withToken($registerRes->json('token'))
            ->getJson('/api/greenhouses')
            ->assertForbidden();
        $this->withToken($registerRes->json('token'))
            ->getJson('/api/seller/products')
            ->assertForbidden();
        $this->getJson('/api/marketplace/sellers')
            ->assertOk()
            ->assertJsonMissing(['store_name' => 'Kebun Petani Maju']);

        // Admin role cannot be self-registered
        $this->postJson('/api/register', [
            'nama' => 'Fake Admin',
            'email' => 'fakeadmin@agrilens.test',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertStatus(422);

        $loginRes = $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'nama' => 'Petani Maju',
                    'email' => 'petani@agrilens.test',
                    'role' => 'seller',
                ],
            ]);

        $token = $loginRes->json('token');

        $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'wrongpassword',
        ])->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.seller_profile.store_name', 'Kebun Petani Maju');

        $this->withToken($token)
            ->postJson('/api/update-profile', [
                'nama' => 'Petani Cerdas',
                'phone' => '08123456789',
            ])
            ->assertOk()
            ->assertJsonPath('user.nama', 'Petani Cerdas');

        $this->withToken($token)
            ->postJson('/api/update-password', [
                'old_password' => 'password123',
                'new_password' => 'newpassword123',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'newpassword123',
        ])->assertOk();
    }

    public function test_modules_crud_and_image_upload_require_admin(): void
    {
        Storage::fake('public');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/modules', [
            'title' => 'Unauthorized',
            'category' => 'Panduan Menanam',
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $createResponse = $this->post('/api/modules', [
            'userId' => $admin->id,
            'title' => 'Tomat Organik',
            'category' => 'Panduan Menanam',
            'short_desc' => 'Ringkas tomat',
            'long_desc' => 'Lengkap tomat',
            'benefits' => 'Vitamin C',
            'planting_steps' => '1. Semai',
            'care_tips' => 'Siram rutin',
            'image' => UploadedFile::fake()->image('tomat.png'),
        ], ['Accept' => 'application/json']);

        $createResponse->assertCreated()->assertJson(['success' => true]);
        $moduleId = $createResponse->json('id');

        $module = Module::findOrFail($moduleId);
        $this->assertStringStartsWith('/uploads/modules/', $module->image);
        Storage::disk('public')->assertExists(ltrim($module->image, '/'));

        $this->getJson('/api/modules')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/modules/category/Panduan%20Menanam')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/modules/{$moduleId}")->assertOk()->assertJsonFragment(['title' => 'Tomat Organik']);

        $this->post("/api/modules/{$moduleId}", [
            '_method' => 'PUT',
            'userId' => $admin->id,
            'title' => 'Tomat Hidroponik',
            'category' => 'Panduan Menanam',
            'short_desc' => 'Updated',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('modules', ['id' => $moduleId, 'title' => 'Tomat Hidroponik']);

        $this->deleteJson("/api/modules/{$moduleId}")->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseMissing('modules', ['id' => $moduleId]);
    }

    public function test_news_and_discussions_crud(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $newsRes = $this->post('/api/news', [
            'userId' => $admin->id,
            'title' => 'Panen Raya Padi',
            'category' => 'Teknologi',
            'post_date' => '2026-06-01',
            'long_desc' => 'Isi berita lengkap.',
            'image' => UploadedFile::fake()->image('padi.jpg'),
        ], ['Accept' => 'application/json']);

        $newsRes->assertCreated();
        $newsId = $newsRes->json('id');

        $this->getJson('/api/news')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/news/{$newsId}")->assertOk()->assertJsonFragment(['title' => 'Panen Raya Padi']);

        $this->post("/api/news/{$newsId}", [
            '_method' => 'PUT',
            'title' => 'Panen Raya Padi Nasional',
            'category' => 'Teknologi',
            'post_date' => '2026-06-02',
            'long_desc' => 'Isi berita diperbarui.',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('news', ['id' => $newsId, 'title' => 'Panen Raya Padi Nasional']);
        $this->deleteJson("/api/news/{$newsId}")->assertOk();
        $this->assertEquals(0, News::count());

        $discRes = $this->postJson('/api/discussions', [
            'content' => 'Bagaimana cara membuat kompos?',
        ])->assertCreated();
        $discId = $discRes->json('id');

        $this->getJson('/api/discussions')->assertOk()->assertJsonCount(1);

        $this->putJson("/api/discussions/{$discId}", [
            'answer' => 'Campurkan daun kering dan EM4.',
        ])->assertOk();

        $this->assertDatabaseHas('discussions', ['id' => $discId, 'answer' => 'Campurkan daun kering dan EM4.']);

        $this->putJson("/api/discussions/{$discId}", ['answer' => null])->assertOk();
        $this->assertDatabaseHas('discussions', ['id' => $discId, 'answer' => null]);

        $this->deleteJson("/api/discussions/{$discId}")->assertOk();
        $this->assertEquals(0, Discussion::count());
    }

    public function test_user_seeder_and_legacy_2b_bcrypt_hash_login(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        $seededUser = User::where('email', 'mraafi122@gmail.com')->firstOrFail();
        $this->assertStringStartsWith('$2y$12$', $seededUser->password);
        $this->assertEquals('admin', $seededUser->role);

        $legacyHash = str_replace('$2y$', '$2b$', password_hash('secret1234', PASSWORD_BCRYPT, ['cost' => 10]));
        DB::table('users')->insert([
            'nama' => 'Legacy Admin',
            'email' => 'legacy@agrilens.test',
            'role' => 'admin',
            'is_active' => true,
            'password' => $legacyHash,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/login', [
            'email' => 'legacy@agrilens.test',
            'password' => 'secret1234',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'nama' => 'Legacy Admin',
                    'email' => 'legacy@agrilens.test',
                ],
            ]);
    }

    public function test_greenhouse_monitoring_care_recommendations_and_iot_ready_ingestion(): void
    {
        Storage::fake('public');

        $seller = $this->createVerifiedSeller();
        Sanctum::actingAs($seller);

        // Creating a greenhouse without an image must fail validation
        $this->postJson('/api/greenhouses', [
            'name' => 'Greenhouse Tanpa Foto',
            'location' => 'Blok A',
        ])->assertStatus(422)->assertJsonValidationErrors(['image']);

        // Creating with non-image file must fail validation
        $this->post('/api/greenhouses', [
            'name' => 'Greenhouse Format Salah',
            'location' => 'Blok A',
            'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors(['image']);

        $ghRes = $this->post('/api/greenhouses', [
            'name' => 'Greenhouse Melati',
            'location' => 'Blok B2',
            'area_m2' => 80,
            'target_temp_min' => 20,
            'target_temp_max' => 30,
            'target_humidity_min' => 60,
            'target_humidity_max' => 80,
            'target_ph_min' => 5.5,
            'target_ph_max' => 7.0,
            'image' => UploadedFile::fake()->image('melati-gh.jpg', 640, 480),
        ], ['Accept' => 'application/json'])->assertCreated();

        $ghId = $ghRes->json('greenhouse.id');
        $firstImagePath = $ghRes->json('greenhouse.image');
        $this->assertNotEmpty($firstImagePath);
        Storage::disk('public')->assertExists(ltrim($firstImagePath, '/'));

        // Updating without re-uploading preserves existing image
        $this->post("/api/greenhouses/{$ghId}", [
            '_method' => 'PUT',
            'name' => 'Greenhouse Melati Updated',
            'location' => 'Blok B2',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('greenhouse.name', 'Greenhouse Melati Updated')
            ->assertJsonPath('greenhouse.image', $firstImagePath);

        // Updating with new image replaces and deletes old image
        $replaceRes = $this->post("/api/greenhouses/{$ghId}", [
            '_method' => 'PUT',
            'name' => 'Greenhouse Melati',
            'location' => 'Blok B2',
            'image' => UploadedFile::fake()->image('melati-v2.png', 800, 600),
        ], ['Accept' => 'application/json'])->assertOk();

        $secondImagePath = $replaceRes->json('greenhouse.image');
        $this->assertNotEquals($firstImagePath, $secondImagePath);
        Storage::disk('public')->assertMissing(ltrim($firstImagePath, '/'));
        Storage::disk('public')->assertExists(ltrim($secondImagePath, '/'));

        // Legacy greenhouse with missing image must require upload on update
        DB::table('greenhouses')->where('id', $ghId)->update(['image' => null]);
        $this->post("/api/greenhouses/{$ghId}", [
            '_method' => 'PUT',
            'name' => 'Greenhouse Melati No Image',
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors(['image']);

        $restoreRes = $this->post("/api/greenhouses/{$ghId}", [
            '_method' => 'PUT',
            'name' => 'Greenhouse Melati',
            'image' => UploadedFile::fake()->image('melati-v3.webp', 800, 600),
        ], ['Accept' => 'application/json'])->assertOk();
        $thirdImagePath = $restoreRes->json('greenhouse.image');
        Storage::disk('public')->assertExists(ltrim($thirdImagePath, '/'));

        $plantRes = $this->postJson("/api/greenhouses/{$ghId}/plants", [
            'name' => 'Selada Hijau',
            'variety' => 'Romaine',
            'planted_at' => '2026-12-01',
            'quantity' => 50,
        ])->assertCreated();

        $plantId = $plantRes->json('plant.id');

        // Growth log with condition 'sakit' auto-generates care recommendation
        $this->postJson("/api/plants/{$plantId}/growth-logs", [
            'height_cm' => 15.5,
            'leaf_count' => 8,
            'condition' => 'sakit',
            'notes' => 'Bercak kuning di daun bawah',
        ])
            ->assertCreated()
            ->assertJsonPath('recommendation.severity', 'critical');

        // Manual environment reading with dry soil & high temperature auto-generates recommendations
        $envRes = $this->postJson("/api/greenhouses/{$ghId}/environment-logs", [
            'temperature_c' => 36.0,
            'air_humidity_pct' => 50.0,
            'soil_moisture_pct' => 22.0,
            'soil_ph' => 5.0,
        ])->assertCreated();

        $this->assertEquals('manual', $envRes->json('environment_log.source'));
        $this->assertGreaterThanOrEqual(3, count($envRes->json('recommendations_generated')));

        // Future IoT ingestion uses the exact same pipeline
        $this->postJson('/api/iot/environment-logs', [
            'greenhouse_id' => $ghId,
            'device_code' => 'ESP32-GH-01',
            'temperature_c' => 26.5,
            'air_humidity_pct' => 70.0,
            'soil_moisture_pct' => 60.0,
            'soil_ph' => 6.4,
        ])
            ->assertCreated()
            ->assertJsonPath('environment_log.source', 'iot_sensor')
            ->assertJsonPath('environment_log.device_code', 'ESP32-GH-01');

        // Care schedule & care execution
        $schedRes = $this->postJson("/api/plants/{$plantId}/care-schedules", [
            'care_type' => 'watering',
            'title' => 'Siram Pagi',
            'frequency_days' => 2,
            'next_due_date' => '2026-12-19',
        ])->assertCreated();

        $schedId = $schedRes->json('schedule.id');

        $this->postJson("/api/plants/{$plantId}/care-logs", [
            'care_schedule_id' => $schedId,
            'care_type' => 'watering',
            'performed_at' => '2026-12-19 08:00:00',
            'notes' => 'Disiram merata',
        ])->assertCreated();

        $this->assertDatabaseHas('care_schedules', [
            'id' => $schedId,
            'next_due_date' => '2026-12-21',
        ]);

        // Harvest record updates plant status to harvested when completed
        $this->postJson("/api/plants/{$plantId}/harvests", [
            'scheduled_date' => '2026-12-20',
            'harvested_at' => '2026-12-20',
            'quantity' => 12.5,
            'unit' => 'kg',
            'quality_grade' => 'A',
            'status' => 'completed',
        ])->assertCreated();

        $this->assertDatabaseHas('greenhouse_plants', [
            'id' => $plantId,
            'status' => 'harvested',
        ]);
    }

    public function test_ai_camera_structured_plant_analysis_and_manual_soil_recommendation(): void
    {
        Storage::fake('public');
        config([
            'services.gemini.api_key' => 'AIzaTestGeminiKey',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'is_plant' => true,
                                    'plant_name' => 'Tomat',
                                    'leaf_condition' => 'Daun Menguning di Bagian Bawah',
                                    'disease_indication' => 'Indikasi awal bercak daun',
                                    'nutrient_deficiency' => 'Kemungkinan defisiensi Nitrogen (N)',
                                    'handling_recommendations' => [
                                        'Pangkas daun yang menguning parah',
                                        'Berikan pupuk kaya nitrogen organik',
                                    ],
                                    'summary' => 'Tanaman tomat menunjukkan gejala kekurangan nitrogen dan bercak ringan.',
                                ]),
                            ]],
                        ],
                    ]],
                ])
                ->push([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'soil_summary' => 'Tanah lempung dengan pH netral 6.5 sangat ideal untuk hortikultura.',
                                    'recommended_plants' => [
                                        [
                                            'name' => 'Cabai Merah',
                                            'suitability' => 'Sangat Cocok',
                                            'reason' => 'pH netral dan drainase baik mendukung pertumbuhan akar.',
                                            'media_tips' => 'Tambahkan kompos matang 20%.',
                                        ],
                                    ],
                                    'soil_improvement_tips' => ['Jaga kelembapan stabil 60%.'],
                                ]),
                            ]],
                        ],
                    ]],
                ]),
        ]);

        Storage::fake('public');

        $seller = $this->createVerifiedSeller();
        Sanctum::actingAs($seller);

        $gh = $this->post('/api/greenhouses', [
            'name' => 'GH AI',
            'location' => 'Blok C',
            'image' => UploadedFile::fake()->image('gh-ai.jpg', 400, 300),
        ], ['Accept' => 'application/json'])->assertCreated()->json('greenhouse');
        $plant = $this->postJson("/api/greenhouses/{$gh['id']}/plants", [
            'name' => 'Tomat Cherry',
            'planted_at' => '2026-12-01',
        ])->json('plant');

        $this->postJson('/api/ai/analyze-plant', [
            'base64' => base64_encode('fake-image'),
            'mediaType' => 'image/png',
            'plant_id' => $plant['id'],
        ])
            ->assertOk()
            ->assertJsonPath('analysis.plant_name', 'Tomat')
            ->assertJsonPath('recommendation_created.source', 'ai_camera')
            ->assertJsonPath('diagnosis.parsed_result.summary', 'Tanaman tomat menunjukkan gejala kekurangan nitrogen dan bercak ringan.');

        $soilPhoto = UploadedFile::fake()->image('soil-condition.png', 200, 200);

        $soilRes = $this->post('/api/ai/recommend-soil-plants', [
            'soil_ph' => 6.5,
            'soil_texture' => 'lempung',
            'soil_moisture_level' => 'lembap',
            'drainage' => 'baik',
            'sunlight_exposure' => 'penuh',
            'notes' => 'Polybag 30cm',
            'photo' => $soilPhoto,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('result.recommended_plants.0.name', 'Cabai Merah')
            ->assertJsonPath('diagnosis.parsed_result.soil_summary', 'Tanah lempung dengan pH netral 6.5 sangat ideal untuk hortikultura.')
            ->assertJsonPath('diagnosis.parsed_result.soil_improvement_tips.0', 'Jaga kelembapan stabil 60%.');

        $imagePath = $soilRes->json('diagnosis.image_path');
        $this->assertNotEmpty($imagePath);
        Storage::disk('public')->assertExists(ltrim((string) $imagePath, '/'));

        $this->getJson('/api/ai/diagnoses')
            ->assertOk()
            ->assertJsonFragment(['soil_summary' => 'Tanah lempung dengan pH netral 6.5 sangat ideal untuk hortikultura.'])
            ->assertJsonFragment(['summary' => 'Tanaman tomat menunjukkan gejala kekurangan nitrogen dan bercak ringan.']);
    }

    public function test_marketplace_cod_gate_1_to_4_and_admin_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = $this->createVerifiedSeller();
        $buyer = User::factory()->create(['role' => 'buyer']);

        // Seller sets up store and product
        Sanctum::actingAs($seller);
        $this->putJson('/api/seller/profile', [
            'store_name' => 'Tani Sejahtera',
            'bio' => 'Bibit greenhouse unggulan',
            'phone' => '081200001111',
            'supported_gates' => Order::GATES,
        ])->assertOk();

        $prodRes = $this->postJson('/api/seller/products', [
            'name' => 'Bibit Tomat Unggul',
            'category' => 'Bibit',
            'description' => 'Sehat dan siap tanam.',
            'price' => 12000,
            'stock' => 10,
            'unit' => 'polybag',
        ])->assertCreated();

        $productId = $prodRes->json('product.id');
        $sellerId = $prodRes->json('product.seller_id');

        // Public catalog
        $this->getJson('/api/marketplace/products')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Bibit Tomat Unggul']);

        // Seller & Admin are forbidden from cart/checkout & buyer order endpoints
        Sanctum::actingAs($seller);
        $this->postJson('/api/orders', [
            'seller_id' => $sellerId,
            'gate_code' => 'gate_1',
            'buyer_phone' => '081200001111',
            'items' => [['product_id' => $productId, 'quantity' => 1]],
        ])->assertForbidden();
        $this->getJson('/api/orders')->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson('/api/orders', [
            'seller_id' => $sellerId,
            'gate_code' => 'gate_1',
            'buyer_phone' => '081200002222',
            'items' => [['product_id' => $productId, 'quantity' => 1]],
        ])->assertForbidden();
        $this->getJson('/api/orders')->assertForbidden();

        // Buyer checks out via Gate 2 Telkom University & Indomaret Fresh Podomoro Park COD
        Sanctum::actingAs($buyer);
        $orderRes = $this->postJson('/api/orders', [
            'seller_id' => $sellerId,
            'gate_code' => 'gate_2',
            'meetup_note' => 'Besok jam 09:00',
            'buyer_phone' => '081399998888',
            'items' => [
                ['product_id' => $productId, 'quantity' => 3],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('order.gate_code', 'gate_2')
            ->assertJsonPath('order.payment_method', 'cod')
            ->assertJsonPath('order.total_amount', 36000);

        $orderId = $orderRes->json('order.id');
        $this->assertEquals(7, Product::findOrFail($productId)->stock);

        // Seller progresses Gate COD flow to completed
        Sanctum::actingAs($seller);
        $this->patchJson("/api/seller/orders/{$orderId}/status", ['status' => 'confirmed'])->assertOk();
        $this->patchJson("/api/seller/orders/{$orderId}/status", ['status' => 'preparing'])->assertOk();
        $this->patchJson("/api/seller/orders/{$orderId}/status", ['status' => 'ready_at_gate'])->assertOk();
        $this->patchJson("/api/seller/orders/{$orderId}/status", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('order.payment_status', 'paid');

        // Buyer creates second order and cancels while pending -> stock restored
        Sanctum::actingAs($buyer);
        $order2Id = $this->postJson('/api/orders', [
            'seller_id' => $sellerId,
            'gate_code' => 'indomaret_podomoro',
            'buyer_phone' => '081399998888',
            'items' => [
                ['product_id' => $productId, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('order.gate_code', 'indomaret_podomoro')
            ->json('order.id');

        $this->assertEquals(5, Product::findOrFail($productId)->stock);

        $this->patchJson("/api/orders/{$order2Id}/cancel")
            ->assertOk()
            ->assertJsonPath('order.status', 'cancelled');

        $this->assertEquals(7, Product::findOrFail($productId)->stock);

        // Admin views platform management overview & users, and cannot access Seller greenhouse/product operations
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/overview')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'stats' => [
                    'users_total',
                    'users_admin',
                    'users_seller',
                    'users_buyer',
                    'seller_pending_count',
                    'seller_approved_count',
                    'seller_rejected_count',
                    'modules_total',
                    'news_total',
                    'discussions_total',
                ],
            ]);

        $this->getJson('/api/admin/users')->assertOk();
        $this->getJson('/api/greenhouses')->assertForbidden();
        $this->getJson('/api/seller/products')->assertForbidden();
    }

    public function test_seller_application_verification_reject_resubmit_and_approve_flow(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $regRes = $this->post('/api/register', [
            'nama' => 'Sari Kebun',
            'email' => 'sari@agrilens.test',
            'password' => 'password123',
            'role' => 'seller',
            'phone' => '081277778888',
            'store_name' => 'Taman Sari',
            'address' => 'Jl. Melati No. 5',
            'bio' => 'Budidaya tanaman hias dan sayuran.',
            'logo' => UploadedFile::fake()->image('logo.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $sellerId = $regRes->json('user.id');
        $sellerUser = User::findOrFail($sellerId);

        // Admin rejects application with a reason
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/users?seller_status=pending')
            ->assertOk()
            ->assertJsonFragment(['email' => 'sari@agrilens.test']);

        $this->patchJson("/api/admin/users/{$sellerId}/verify-seller", [
            'status' => 'rejected',
            'rejection_reason' => 'Foto logo kurang jelas, silakan unggah ulang.',
        ])
            ->assertOk()
            ->assertJsonPath('user.seller_profile.verification_status', 'rejected');

        // Seller sees rejection status and resubmits
        Sanctum::actingAs($sellerUser);
        $this->getJson('/api/seller/application')
            ->assertOk()
            ->assertJsonPath('seller_profile.verification_status', 'rejected')
            ->assertJsonPath('seller_profile.rejection_reason', 'Foto logo kurang jelas, silakan unggah ulang.');

        $this->post('/api/seller/application', [
            'nama' => 'Sari Kebun',
            'phone' => '081277778888',
            'store_name' => 'Taman Sari Lestari',
            'address' => 'Jl. Melati No. 5, Blok B',
            'bio' => 'Budidaya tanaman hias dan sayuran hidroponik.',
            'logo' => UploadedFile::fake()->image('logo-baru.png'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('user.seller_profile.verification_status', 'pending')
            ->assertJsonPath('user.seller_profile.store_name', 'Taman Sari Lestari');

        // Still blocked before approval
        $this->getJson('/api/greenhouses')->assertForbidden();

        // Admin approves application
        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/users/{$sellerId}/verify-seller", [
            'status' => 'approved',
        ])
            ->assertOk()
            ->assertJsonPath('user.seller_profile.verification_status', 'approved');

        // Approved seller can now access Seller dashboard routes and store appears publicly
        Sanctum::actingAs($sellerUser->fresh());
        $this->getJson('/api/greenhouses')->assertOk();
        $this->getJson('/api/seller/products')->assertOk();

        // Single phone number stays synchronized across user & seller profile
        $this->postJson('/api/update-profile', [
            'nama' => 'Sari Kebun Updated',
            'phone' => '081900001111',
        ])
            ->assertOk()
            ->assertJsonPath('user.phone', '081900001111')
            ->assertJsonPath('user.seller_profile.phone', '081900001111');

        $this->putJson('/api/seller/profile', [
            'store_name' => 'Taman Sari Lestari',
            'phone' => '081900002222',
            'bio' => 'Budidaya tanaman hias dan sayuran hidroponik.',
            'address' => 'Jl. Melati No. 5, Blok B',
        ])
            ->assertOk()
            ->assertJsonPath('seller_profile.phone', '081900002222');

        $this->assertDatabaseHas('users', [
            'id' => $sellerId,
            'phone' => '081900002222',
        ]);

        $this->getJson('/api/marketplace/sellers')
            ->assertOk()
            ->assertJsonFragment(['store_name' => 'Taman Sari Lestari']);
    }

    public function test_pagination_and_unverified_seller_checkout_protection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $pendingSellerUser = User::factory()->create(['role' => 'seller']);
        $pendingProfile = SellerProfile::create([
            'user_id' => $pendingSellerUser->id,
            'store_name' => 'Kebun Pending',
            'slug' => 'kebun-pending-' . $pendingSellerUser->id,
            'phone' => '081200001111',
            'verification_status' => 'pending',
        ]);
        $pendingProduct = Product::create([
            'seller_id' => $pendingProfile->id,
            'name' => 'Produk Pending',
            'category' => 'Tanaman Hias',
            'description' => 'Produk dari seller pending',
            'price' => 25000,
            'stock' => 10,
            'unit' => 'pot',
            'is_active' => true,
        ]);

        // Unverified seller product cannot be checked out directly
        $this->actingAs($buyer)->postJson('/api/orders', [
            'seller_id' => $pendingProfile->id,
            'gate_code' => 'gate_2',
            'buyer_phone' => '081299990000',
            'items' => [
                ['product_id' => $pendingProduct->id, 'quantity' => 1],
            ],
        ])->assertStatus(422);

        // Pagination metadata works on admin/users
        $this->actingAs($admin)->getJson('/api/admin/users?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'users')
            ->assertJsonPath('pagination.per_page', 2)
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonPath('pagination.last_page', 2);

        // Pagination works on public modules endpoint without breaking unpaginated callers
        foreach (['Modul Satu', 'Modul Dua', 'Modul Tiga'] as $title) {
            Module::create([
                'title' => $title,
                'category' => 'Panduan Menanam',
                'short_desc' => 'Ringkasan ' . $title,
                'long_desc' => 'Deskripsi lengkap ' . $title,
            ]);
        }
        $this->getJson('/api/modules?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'modules')
            ->assertJsonPath('pagination.total', 3);
    }

    public function test_full_database_seeder_runs_cleanly(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'mraafi122@gmail.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'seller@agrilens.test', 'role' => 'seller']);
        $this->assertDatabaseHas('users', ['email' => 'buyer@agrilens.test', 'role' => 'buyer']);
        $this->assertDatabaseHas('greenhouses', ['name' => 'Greenhouse Utama Blok A']);
        $this->assertDatabaseHas('orders', ['order_code' => 'AGL-DEMO-0001', 'gate_code' => 'gate_1', 'payment_method' => 'cod']);
    }
}
