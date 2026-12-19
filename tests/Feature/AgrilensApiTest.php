<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Module;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgrilensApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'app' => 'AgriLens',
            ]);
    }

    public function test_auth_register_login_update_profile_and_password_flow(): void
    {
        $this->postJson('/api/register', [
            'nama' => 'Petani Maju',
            'email' => 'petani@agrilens.test',
            'password' => 'password123',
        ])
            ->assertCreated()
            ->assertJson(['success' => true]);

        $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'nama' => 'Petani Maju',
                    'email' => 'petani@agrilens.test',
                ],
            ]);

        $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'wrongpassword',
        ])->assertUnauthorized();

        $this->postJson('/api/update-profile', [
            'email' => 'petani@agrilens.test',
            'nama' => 'Petani Cerdas',
        ])
            ->assertOk()
            ->assertJsonPath('user.nama', 'Petani Cerdas');

        $this->postJson('/api/update-password', [
            'email' => 'petani@agrilens.test',
            'old_password' => 'password123',
            'new_password' => 'newpassword123',
        ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->postJson('/api/login', [
            'email' => 'petani@agrilens.test',
            'password' => 'newpassword123',
        ])->assertOk();
    }

    public function test_modules_crud_and_image_upload(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $createResponse = $this->post('/api/modules', [
            'userId' => $user->id,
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

        $this->getJson('/api/modules')
            ->assertOk()
            ->assertJsonCount(1);

        $this->getJson('/api/modules/category/Panduan%20Menanam')
            ->assertOk()
            ->assertJsonCount(1);

        $this->getJson("/api/modules/{$moduleId}")
            ->assertOk()
            ->assertJsonFragment(['title' => 'Tomat Organik']);

        $this->post("/api/modules/{$moduleId}", [
            '_method' => 'PUT',
            'userId' => $user->id,
            'title' => 'Tomat Hidroponik',
            'category' => 'Panduan Menanam',
            'short_desc' => 'Updated',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('modules', [
            'id' => $moduleId,
            'title' => 'Tomat Hidroponik',
        ]);

        $this->deleteJson("/api/modules/{$moduleId}")
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('modules', ['id' => $moduleId]);
    }

    public function test_news_and_discussions_crud(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $newsRes = $this->post('/api/news', [
            'userId' => $user->id,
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

        $this->assertDatabaseHas('discussions', [
            'id' => $discId,
            'answer' => 'Campurkan daun kering dan EM4.',
        ]);

        $this->putJson("/api/discussions/{$discId}", [
            'answer' => null,
        ])->assertOk();

        $this->assertDatabaseHas('discussions', [
            'id' => $discId,
            'answer' => null,
        ]);

        $this->deleteJson("/api/discussions/{$discId}")->assertOk();
        $this->assertEquals(0, Discussion::count());
    }

    public function test_user_seeder_and_legacy_2b_bcrypt_hash_login(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        $seededUser = User::where('email', 'mraafi122@gmail.com')->firstOrFail();
        $this->assertStringStartsWith('$2y$12$', $seededUser->password);

        // Ensure legacy $2b$ bcrypt hashes (from Node bcryptjs) are handled without throwing
        $legacyHash = str_replace('$2y$', '$2b$', password_hash('secret1234', PASSWORD_BCRYPT, ['cost' => 10]));
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'nama' => 'Legacy Admin',
            'email' => 'legacy@agrilens.test',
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

    public function test_ai_endpoints_proxy_groq_responses(): void
    {
        config(['services.groq.api_key' => 'test-key']);

        Http::fake([
            'https://api.groq.com/*' => Http::sequence()
                ->push([
                    'choices' => [
                        ['message' => ['content' => 'Tanaman cabai terlihat sehat.']],
                    ],
                ])
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'content' => json_encode([
                                    'questions' => [
                                        [
                                            'q' => 'Pupuk organik berasal dari?',
                                            'a' => ['Bahan alami', 'Plastik', 'Logam', 'Kaca'],
                                            'correct' => 0,
                                            'emoji' => '🌿',
                                        ],
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ]),
        ]);

        $this->postJson('/api/analyze-image', [
            'base64' => base64_encode('fake-image'),
            'mediaType' => 'image/png',
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'text' => 'Tanaman cabai terlihat sehat.',
            ]);

        $this->getJson('/api/generate-quiz')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['q' => 'Pupuk organik berasal dari?']);
    }
}
