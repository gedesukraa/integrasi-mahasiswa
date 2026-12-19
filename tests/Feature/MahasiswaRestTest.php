<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaRestTest extends TestCase
{
    use RefreshDatabase;

    private function samplePayload(array $overrides = []): array
    {
        return array_merge([
            'nim' => '230001',
            'nama' => 'Ayu Lestari',
            'angkatan' => 2023,
            'jurusan' => 'Teknologi Informasi',
        ], $overrides);
    }

    public function test_post_without_idempotency_key_returns_400(): void
    {
        $this->postJson('/api/v1/mahasiswa', $this->samplePayload())
            ->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Header Idempotency-Key wajib diisi.',
                'data' => null,
            ]);

        $this->assertDatabaseCount('mahasiswas', 0);
    }

    public function test_post_with_idempotency_key_creates_and_replays_without_duplicate(): void
    {
        $first = $this->withHeader('Idempotency-Key', 'mhs-230001-v1')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload());

        $first->assertStatus(201)
            ->assertHeader('Idempotency-Replayed', 'false')
            ->assertJson([
                'success' => true,
                'message' => 'Mahasiswa berhasil ditambahkan.',
                'data' => ['nim' => '230001', 'nama' => 'Ayu Lestari'],
            ]);

        $second = $this->withHeader('Idempotency-Key', 'mhs-230001-v1')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload());

        $second->assertStatus(201)
            ->assertHeader('Idempotency-Replayed', 'true')
            ->assertJson($first->json());

        $this->assertDatabaseCount('mahasiswas', 1);
    }

    public function test_post_same_key_different_payload_returns_409(): void
    {
        $this->withHeader('Idempotency-Key', 'mhs-230001-v1')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload())
            ->assertStatus(201);

        $this->withHeader('Idempotency-Key', 'mhs-230001-v1')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload(['nama' => 'Nama Berbeda']))
            ->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'Idempotency-Key telah dipakai untuk payload berbeda.',
                'data' => null,
            ]);

        $this->assertDatabaseCount('mahasiswas', 1);
    }

    public function test_post_invalid_payload_returns_422(): void
    {
        $this->withHeader('Idempotency-Key', 'invalid-1')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload(['nim' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nim']);

        $this->withHeader('Idempotency-Key', 'invalid-2')
            ->postJson('/api/v1/mahasiswa', $this->samplePayload(['angkatan' => 1999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['angkatan']);
    }

    public function test_get_pagination_filter_and_search(): void
    {
        Mahasiswa::create(['nim' => '230001', 'nama' => 'Ayu Lestari', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi']);
        Mahasiswa::create(['nim' => '230002', 'nama' => 'Made Pratama', 'angkatan' => 2023, 'jurusan' => 'Teknik Elektro']);
        Mahasiswa::create(['nim' => '220001', 'nama' => 'Putu Artha', 'angkatan' => 2022, 'jurusan' => 'Teknologi Informasi']);

        $this->getJson('/api/v1/mahasiswa?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/v1/mahasiswa?angkatan=2023')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/mahasiswa?jurusan=Teknologi%20Informasi')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/mahasiswa?search=Ayu')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nim', '230001');
    }

    public function test_show_patch_delete_and_404(): void
    {
        $m = Mahasiswa::create($this->samplePayload());

        $this->getJson("/api/v1/mahasiswa/{$m->id}")
            ->assertOk()
            ->assertJsonPath('data.nim', '230001');

        $this->patchJson("/api/v1/mahasiswa/{$m->id}", ['jurusan' => 'Teknik Elektro'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Mahasiswa berhasil diperbarui.',
                'data' => ['jurusan' => 'Teknik Elektro'],
            ]);

        $this->deleteJson("/api/v1/mahasiswa/{$m->id}")
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Mahasiswa berhasil dihapus.',
                'data' => null,
            ]);

        $this->getJson("/api/v1/mahasiswa/{$m->id}")
            ->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Data tidak ditemukan.',
                'data' => null,
            ]);
    }

    public function test_correlation_id_header_is_echoed(): void
    {
        $this->withHeader('X-Correlation-ID', 'kelompok-01-uji-01')
            ->getJson('/api/v1/mahasiswa')
            ->assertOk()
            ->assertHeader('X-Correlation-ID', 'kelompok-01-uji-01');
    }
}
