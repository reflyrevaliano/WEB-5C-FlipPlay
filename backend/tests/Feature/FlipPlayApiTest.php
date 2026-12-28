<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeValidPng(string $name = 'cover.png'): UploadedFile
    {
        // Valid 1x1 transparent PNG bytes (bekerja tanpa ekstensi PHP GD)
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($name, $pngBinary);
    }

    public function test_register_forces_user_role_and_validates_input(): void
    {
        $invalid = $this->postJson('/api/auth/register', [
            'name' => 'A',
            'email' => 'not-an-email',
            'password' => '123',
        ]);
        $invalid->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'password']);

        // Kirim role: 'creator' untuk menguji proteksi mass-assignment Modul 5
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@flipplay.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'creator',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'budi@flipplay.test')
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@flipplay.test',
            'role' => 'user',
        ]);
    }

    public function test_login_me_and_logout_invalidate_jwt_token(): void
    {
        $this->seed();

        $badLogin = $this->postJson('/api/auth/login', [
            'email' => 'user@flipplay.test',
            'password' => 'wrong-password',
        ]);
        $badLogin->assertStatus(401);

        $badPortalUserToCreator = $this->postJson('/api/auth/login', [
            'email' => 'user@flipplay.test',
            'password' => 'password123',
            'expected_role' => 'creator',
        ]);
        $badPortalUserToCreator->assertStatus(403);

        $badPortalCreatorToUser = $this->postJson('/api/auth/login', [
            'email' => 'abu@gmail.com',
            'password' => 'abubakar',
            'expected_role' => 'user',
        ]);
        $badPortalCreatorToUser->assertStatus(403);

        $creatorPortalLogin = $this->postJson('/api/auth/login', [
            'email' => 'abu@gmail.com',
            'password' => 'abubakar',
            'expected_role' => 'creator',
        ]);
        $creatorPortalLogin->assertStatus(200)
            ->assertJsonPath('user.email', 'abu@gmail.com')
            ->assertJsonPath('user.role', 'creator');

        $login = $this->postJson('/api/auth/login', [
            'email' => 'user@flipplay.test',
            'password' => 'password123',
            'expected_role' => 'user',
        ]);
        $login->assertStatus(200)
            ->assertJsonStructure(['message', 'user', 'token', 'token_type', 'expires_in'])
            ->assertJsonPath('user.role', 'user');

        $token = $login->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'user@flipplay.test');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertStatus(200);

        // Token yang sudah logout harus ditolak dengan 401
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_public_media_listing_filtering_pagination_and_detail(): void
    {
        $this->seed();

        $list = $this->getJson('/api/media?per_page=6&page=1');
        $list->assertStatus(200)
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.total', 18);

        // Pastikan seluruh 13 Aura tersedia dan tiap media memiliki cover unik sesuai judul
        $seededAuras = Media::query()->distinct()->pluck('aura')->all();
        sort($seededAuras);
        $expectedAuras = Media::AURAS;
        sort($expectedAuras);
        $this->assertSame($expectedAuras, $seededAuras);
        $this->assertCount(13, Media::AURAS);
        $this->assertSame(18, Media::query()->whereNotNull('cover_path')->distinct('cover_path')->count('cover_path'));

        $newAuraSearch = $this->getJson('/api/media?aura=Mind-Bending');
        $newAuraSearch->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Steins;Gate');

        $search = $this->getJson('/api/media?search=Frieren&aura=Melancholy&type=manga');
        $search->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', "Frieren: Beyond Journey's End");

        $media = Media::query()->where('title', "Frieren: Beyond Journey's End")->firstOrFail();

        $detail = $this->getJson("/api/media/{$media->id}");
        $detail->assertStatus(200)
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonMissingPath('data.creator.email')
            ->assertJsonMissingPath('data.collectors.0.email')
            ->assertJsonStructure([
                'data' => ['id', 'title', 'type', 'genre', 'aura', 'cover_url', 'creator', 'collectors'],
            ]);
    }

    public function test_user_collections_attach_conflict_409_and_detach(): void
    {
        $this->seed();

        $this->getJson('/api/collections')->assertStatus(401);

        $token = $this->postJson('/api/auth/login', [
            'email' => '  USER@flipplay.test ',
            'password' => 'password123',
        ])->json('token');

        $uncollected = Media::query()->where('title', 'Dandadan')->firstOrFail();

        // Tambah ke koleksi
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $uncollected->id])
            ->assertStatus(201);

        // Ambil daftar koleksi pribadi
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/collections')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        // Duplikat ke koleksi harus 409 Conflict
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $uncollected->id])
            ->assertStatus(409);

        // Hapus dari koleksi
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/collections/{$uncollected->id}")
            ->assertStatus(200);

        // Hapus lagi harus 404
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/collections/{$uncollected->id}")
            ->assertStatus(404);
    }

    public function test_creator_studio_rbac_and_file_upload_crud(): void
    {
        Storage::fake('public');
        $this->seed();

        // Unauthenticated -> 401
        $this->postJson('/api/creator/media', [])->assertStatus(401);

        // Role 'user' -> 403 Forbidden
        $userToken = $this->postJson('/api/auth/login', [
            'email' => 'user@flipplay.test',
            'password' => 'password123',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/creator/media')
            ->assertStatus(403);

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/creator/media', ['title' => 'Blocked'])
            ->assertStatus(403);

        // Role 'creator' -> Berhasil CRUD + File Upload
        $creatorToken = $this->postJson('/api/auth/login', [
            'email' => 'abu@gmail.com',
            'password' => 'abubakar',
            'expected_role' => 'creator',
        ])->json('token');

        // Validation error 422
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->postJson('/api/creator/media', ['title' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'type', 'genre', 'aura', 'release_year']);

        // Store dengan file gambar valid
        $created = $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->post('/api/creator/media', [
                'title' => 'Blue Box',
                'type' => 'anime',
                'genre' => 'Romance, Sports',
                'aura' => 'Melancholy',
                'release_year' => 2024,
                'episodes_or_chapters' => 25,
                'rating' => 8.4,
                'synopsis' => 'Kisah cinta dan kerja keras atlet badminton dan basket sekolah.',
                'cover' => $this->makeValidPng('bluebox.png'),
            ], ['Accept' => 'application/json']);

        $created->assertStatus(201)
            ->assertJsonPath('data.title', 'Blue Box');

        $mediaId = $created->json('data.id');
        $firstCoverPath = $created->json('data.cover_path');
        $this->assertNotNull($firstCoverPath);
        Storage::disk('public')->assertExists($firstCoverPath);

        // Update via method spoofing POST + _method=PATCH tanpa mengganti cover,
        // sekaligus memastikan nilai null untuk kolom ber-default tidak memicu SQL 500
        $updated = $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->post("/api/creator/media/{$mediaId}", [
                '_method' => 'PATCH',
                'episodes_or_chapters' => '',
                'rating' => 8.8,
            ], ['Accept' => 'application/json']);

        $updated->assertStatus(200)
            ->assertJsonPath('data.rating', 8.8)
            ->assertJsonPath('data.episodes_or_chapters', 25)
            ->assertJsonPath('data.cover_path', $firstCoverPath);

        // Update dengan file baru menghapus file lama
        $updatedCover = $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->post("/api/creator/media/{$mediaId}", [
                '_method' => 'PATCH',
                'cover' => $this->makeValidPng('bluebox-v2.png'),
            ], ['Accept' => 'application/json']);

        $updatedCover->assertStatus(200);
        $secondCoverPath = $updatedCover->json('data.cover_path');
        $this->assertNotEquals($firstCoverPath, $secondCoverPath);
        Storage::disk('public')->assertMissing($firstCoverPath);
        Storage::disk('public')->assertExists($secondCoverPath);

        // Delete media membersihkan database & cover file
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->deleteJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200);

        Storage::disk('public')->assertMissing($secondCoverPath);
        $this->getJson("/api/media/{$mediaId}")->assertStatus(404);
    }

    public function test_user_ratings_crud_ownership_duplicate_and_validation(): void
    {
        $this->seed();

        // Guest ditolak (401)
        $this->getJson('/api/ratings')->assertStatus(401);
        $this->postJson('/api/ratings', ['media_id' => 1, 'score' => 5])->assertStatus(401);

        $userToken = $this->postJson('/api/auth/login', [
            'email' => 'user@flipplay.test',
            'password' => 'password123',
            'expected_role' => 'user',
        ])->json('token');

        $creatorToken = $this->postJson('/api/auth/login', [
            'email' => 'abu@gmail.com',
            'password' => 'abubakar',
            'expected_role' => 'creator',
        ])->json('token');

        $viewer = User::query()->where('email', 'user@flipplay.test')->firstOrFail();
        $creator = User::query()->where('email', 'abu@gmail.com')->firstOrFail();
        $media = Media::query()->where('title', 'Steins;Gate')->firstOrFail();

        // Bersihkan cache guard & token in-process agar request benar-benar memakai JWT header
        auth('api')->forgetUser();
        auth('api')->setToken($userToken);

        // Validasi nilai rating di luar 1..5 atau bukan bilangan bulat -> 422
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/ratings', ['media_id' => $media->id, 'score' => 6])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/ratings', ['media_id' => $media->id, 'score' => 3.5])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['score']);

        // 1. Memberikan rating (201) — user_id dari body diabaikan (anti-spoofing)
        $created = $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/ratings', [
                'media_id' => $media->id,
                'score' => 4,
                'user_id' => $creator->id,
            ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.user_id', $viewer->id)
            ->assertJsonPath('data.media_id', $media->id)
            ->assertJsonPath('data.score', 4)
            ->assertJsonPath('data.media.title', 'Steins;Gate');

        $ratingId = $created->json('data.id');

        // Duplikat rating oleh user sama pada media sama -> 409
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/ratings', ['media_id' => $media->id, 'score' => 5])
            ->assertStatus(409);

        // 2. Melihat rating pribadi (200)
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/ratings')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ratingId)
            ->assertJsonPath('data.0.score', 4);

        // Akun lain tidak boleh melihat/mengubah/menghapus rating milik user ini
        auth('api')->forgetUser();
        auth('api')->setToken($creatorToken);
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->getJson('/api/ratings')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->patchJson("/api/ratings/{$ratingId}", ['score' => 1])
            ->assertStatus(403);

        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->deleteJson("/api/ratings/{$ratingId}")
            ->assertStatus(403);

        // 3. Mengubah rating milik sendiri (200)
        auth('api')->forgetUser();
        auth('api')->setToken($userToken);
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->patchJson("/api/ratings/{$ratingId}", ['score' => 5])
            ->assertStatus(200)
            ->assertJsonPath('data.score', 5);

        // 4. Menghapus rating milik sendiri (200)
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->deleteJson("/api/ratings/{$ratingId}")
            ->assertStatus(200);

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/ratings')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }
}
