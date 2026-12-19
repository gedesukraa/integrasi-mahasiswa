<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaGraphQLTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_all_fields_with_pagination_and_short_selection(): void
    {
        Mahasiswa::create(['nim' => '230001', 'nama' => 'Ayu Lestari', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi']);
        Mahasiswa::create(['nim' => '220001', 'nama' => 'Putu Artha', 'angkatan' => 2022, 'jurusan' => 'Teknik Elektro']);

        $this->postJson('/graphql', [
            'query' => 'query DaftarMahasiswa {
                mahasiswas(first: 5, page: 1) {
                    data { id nim nama angkatan jurusan }
                    paginatorInfo { currentPage lastPage total }
                }
            }',
        ])->assertOk()
            ->assertJsonPath('data.mahasiswas.paginatorInfo.total', 2)
            ->assertJsonStructure([
                'data' => [
                    'mahasiswas' => [
                        'data' => [['id', 'nim', 'nama', 'angkatan', 'jurusan']],
                        'paginatorInfo' => ['currentPage', 'lastPage', 'total'],
                    ],
                ],
            ]);

        $short = $this->postJson('/graphql', [
            'query' => 'query DaftarNamaMahasiswa {
                mahasiswas(first: 5) {
                    data { nim nama }
                }
            }',
        ])->assertOk();

        $firstRow = $short->json('data.mahasiswas.data.0');
        $this->assertEqualsCanonicalizing(['nim', 'nama'], array_keys($firstRow));
    }

    public function test_filter_by_angkatan_jurusan_and_detail_with_variable(): void
    {
        $ayu = Mahasiswa::create(['nim' => '230001', 'nama' => 'Ayu Lestari', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi']);
        Mahasiswa::create(['nim' => '220001', 'nama' => 'Putu Artha', 'angkatan' => 2022, 'jurusan' => 'Teknik Elektro']);

        $this->postJson('/graphql', [
            'query' => 'query MahasiswaAngkatan2023 {
                mahasiswas(angkatan: 2023, first: 10) {
                    data { nim nama angkatan jurusan }
                    paginatorInfo { total }
                }
            }',
        ])->assertOk()
            ->assertJsonPath('data.mahasiswas.paginatorInfo.total', 1)
            ->assertJsonPath('data.mahasiswas.data.0.nim', '230001');

        $this->postJson('/graphql', [
            'query' => 'query MahasiswaTeknologiInformasi {
                mahasiswas(jurusan: "Teknologi Informasi", first: 10) {
                    data { nim nama angkatan }
                }
            }',
        ])->assertOk()
            ->assertJsonCount(1, 'data.mahasiswas.data');

        $this->postJson('/graphql', [
            'query' => 'query DetailMahasiswa($id: ID!) {
                mahasiswa(id: $id) { id nim nama angkatan jurusan }
            }',
            'variables' => ['id' => $ayu->id],
        ])->assertOk()
            ->assertJsonPath('data.mahasiswa.nim', '230001');
    }

    public function test_create_update_delete_mutations(): void
    {
        $created = $this->postJson('/graphql', [
            'query' => 'mutation TambahMahasiswa($input: CreateMahasiswaInput!) {
                createMahasiswa(input: $input) { id nim nama angkatan jurusan }
            }',
            'variables' => [
                'input' => [
                    'nim' => '230002',
                    'nama' => 'Made Pratama',
                    'angkatan' => 2023,
                    'jurusan' => 'Teknologi Informasi',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.createMahasiswa.nim', '230002');

        $id = $created->json('data.createMahasiswa.id');

        $this->postJson('/graphql', [
            'query' => 'mutation UbahMahasiswa($input: UpdateMahasiswaInput!) {
                updateMahasiswa(input: $input) { id nim nama jurusan }
            }',
            'variables' => [
                'input' => [
                    'id' => $id,
                    'nama' => 'Made Pratama Wijaya',
                    'jurusan' => 'Teknologi Informasi',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.updateMahasiswa.nama', 'Made Pratama Wijaya');

        $this->postJson('/graphql', [
            'query' => 'mutation HapusMahasiswa($id: ID!) {
                deleteMahasiswa(id: $id) { id nim nama }
            }',
            'variables' => ['id' => $id],
        ])->assertOk()
            ->assertJsonPath('data.deleteMahasiswa.id', (string) $id);

        $this->assertDatabaseCount('mahasiswas', 0);
    }

    public function test_three_validation_errors(): void
    {
        Mahasiswa::create(['nim' => '230001', 'nama' => 'Ayu Lestari', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi']);

        $mutation = 'mutation TambahMahasiswa($input: CreateMahasiswaInput!) {
            createMahasiswa(input: $input) { id nim }
        }';

        // 1. Duplicate NIM (unique)
        $this->postJson('/graphql', [
            'query' => $mutation,
            'variables' => [
                'input' => ['nim' => '230001', 'nama' => 'Dup', 'angkatan' => 2023, 'jurusan' => 'TI'],
            ],
        ])->assertOk()
            ->assertJsonStructure(['errors']);

        // 2. Nama > 100 chars (max)
        $this->postJson('/graphql', [
            'query' => $mutation,
            'variables' => [
                'input' => ['nim' => '230099', 'nama' => str_repeat('A', 101), 'angkatan' => 2023, 'jurusan' => 'TI'],
            ],
        ])->assertOk()
            ->assertJsonStructure(['errors']);

        // 3. Angkatan 1999 (min)
        $this->postJson('/graphql', [
            'query' => $mutation,
            'variables' => [
                'input' => ['nim' => '230098', 'nama' => 'Valid', 'angkatan' => 1999, 'jurusan' => 'TI'],
            ],
        ])->assertOk()
            ->assertJsonStructure(['errors']);
    }
}
