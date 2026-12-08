<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChunkedUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_unauthenticated_init_is_rejected(): void
    {
        $res = $this->postJson('/api/media/chunk/init', [
            'filename' => 'IMG_4405.mov',
            'file_size' => 12000000,
        ]);

        $res->assertStatus(401);
    }

    public function test_invalid_metadata_and_unsupported_extension_are_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Missing file_size
        $this->postJson('/api/media/chunk/init', [
            'filename' => 'IMG_4405.mov',
        ])->assertStatus(422);

        // Unsupported file extension
        $this->postJson('/api/media/chunk/init', [
            'filename' => 'malware.exe',
            'file_size' => 1024,
        ])->assertStatus(422);
    }

    public function test_small_mp4_and_mov_direct_uploads(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $mp4 = UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4');
        $this->post('/api/media/upload', ['file' => $mp4], ['Accept' => 'application/json'])
            ->assertSuccessful();

        $mov = UploadedFile::fake()->create('IMG_4405.mov', 500, 'video/quicktime');
        $this->post('/api/media/upload', ['file' => $mov], ['Accept' => 'application/json'])
            ->assertSuccessful();
    }

    public function test_large_mov_and_mp4_chunked_upload_with_duplicate_chunk_and_cleanup(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['IMG_4405.mov' => 'video/quicktime', 'travel.mp4' => 'video/mp4'] as $filename => $mime) {
            $init = $this->postJson('/api/media/chunk/init', [
                'filename' => $filename,
                'file_size' => 12000000,
                'mime_type' => $mime,
                'type' => 'video',
            ]);

            $init->assertStatus(201)
                ->assertJsonStructure(['upload_id', 'chunk_size_bytes']);

            $uploadId = $init->json('upload_id');

            // Upload chunk 0, then duplicate chunk 0 (simulating retry)
            $chunk0 = UploadedFile::fake()->createWithContent('part0', str_repeat('A', 2048));
            $this->post('/api/media/chunk/upload', [
                'upload_id' => $uploadId,
                'chunk_index' => 0,
                'chunk' => $chunk0,
            ], ['Accept' => 'application/json'])->assertStatus(200);

            $chunk0Retry = UploadedFile::fake()->createWithContent('part0', str_repeat('A', 2048));
            $this->post('/api/media/chunk/upload', [
                'upload_id' => $uploadId,
                'chunk_index' => 0,
                'chunk' => $chunk0Retry,
            ], ['Accept' => 'application/json'])->assertStatus(200);

            // Upload chunk 1
            $chunk1 = UploadedFile::fake()->createWithContent('part1', str_repeat('B', 1024));
            $this->post('/api/media/chunk/upload', [
                'upload_id' => $uploadId,
                'chunk_index' => 1,
                'chunk' => $chunk1,
            ], ['Accept' => 'application/json'])->assertStatus(200);

            // Complete upload
            $complete = $this->postJson('/api/media/chunk/complete', [
                'upload_id' => $uploadId,
                'total_chunks' => 2,
                'duration' => 14.5,
            ]);

            $complete->assertStatus(201)
                ->assertJsonPath('name', $filename)
                ->assertJsonPath('file_size', 3072);

            $media = MediaFile::find($complete->json('id'));
            $this->assertNotNull($media);
            $this->assertEquals($user->id, $media->user_id);
            $this->assertFalse(is_dir(storage_path("app/chunks/{$user->id}/{$uploadId}")));
        }
    }

    public function test_missing_chunk_preserves_uploaded_chunks_so_interrupted_upload_can_resume(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $init = $this->postJson('/api/media/chunk/init', [
            'filename' => 'interrupted.mov',
            'file_size' => 10000000,
            'mime_type' => 'video/quicktime',
        ])->assertStatus(201);

        $uploadId = $init->json('upload_id');

        // Upload only chunk 0
        $this->post('/api/media/chunk/upload', [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'chunk' => UploadedFile::fake()->createWithContent('part0', str_repeat('X', 1000)),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        // Attempt complete with chunk 1 missing -> 422, and chunk 0 must still exist
        $this->postJson('/api/media/chunk/complete', [
            'upload_id' => $uploadId,
            'total_chunks' => 2,
        ])->assertStatus(422)
          ->assertJsonPath('message', 'Missing chunk #1.');

        // Now upload missing chunk 1 and complete -> 201!
        $this->post('/api/media/chunk/upload', [
            'upload_id' => $uploadId,
            'chunk_index' => 1,
            'chunk' => UploadedFile::fake()->createWithContent('part1', str_repeat('Y', 500)),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $this->postJson('/api/media/chunk/complete', [
            'upload_id' => $uploadId,
            'total_chunks' => 2,
        ])->assertStatus(201)
          ->assertJsonPath('file_size', 1500);
    }

    public function test_user_ownership_isolation_blocks_cross_user_chunk_access(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        Sanctum::actingAs($owner);
        $uploadId = $this->postJson('/api/media/chunk/init', [
            'filename' => 'private.mov',
            'file_size' => 9000000,
        ])->assertStatus(201)->json('upload_id');

        // Attacker tries to upload chunk or complete owner's upload_id -> 404
        Sanctum::actingAs($attacker);
        $this->post('/api/media/chunk/upload', [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'chunk' => UploadedFile::fake()->createWithContent('part0', 'hack'),
        ], ['Accept' => 'application/json'])->assertStatus(404);

        $this->postJson('/api/media/chunk/complete', [
            'upload_id' => $uploadId,
            'total_chunks' => 1,
        ])->assertStatus(404);

        // Clean up owner's temp dir
        @unlink(storage_path("app/chunks/{$owner->id}/{$uploadId}/meta.json"));
        @rmdir(storage_path("app/chunks/{$owner->id}/{$uploadId}"));
    }
}
