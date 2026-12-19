<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use Illuminate\Database\Seeder;

class MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['nim' => '220001', 'nama' => 'Putu Artha Wijaya', 'angkatan' => 2022, 'jurusan' => 'Teknologi Informasi'],
            ['nim' => '220002', 'nama' => 'Ni Luh Sari Dewi', 'angkatan' => 2022, 'jurusan' => 'Teknik Elektro'],
            ['nim' => '220003', 'nama' => 'I Kadek Yoga', 'angkatan' => 2022, 'jurusan' => 'Akuntansi'],
            ['nim' => '230001', 'nama' => 'Ayu Lestari', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi'],
            ['nim' => '230002', 'nama' => 'Made Pratama', 'angkatan' => 2023, 'jurusan' => 'Teknologi Informasi'],
            ['nim' => '230003', 'nama' => 'Komang Budi Santoso', 'angkatan' => 2023, 'jurusan' => 'Teknik Elektro'],
            ['nim' => '230004', 'nama' => 'Ketut Rina Maharani', 'angkatan' => 2023, 'jurusan' => 'Akuntansi'],
            ['nim' => '240001', 'nama' => 'Gede Dharma Putra', 'angkatan' => 2024, 'jurusan' => 'Teknologi Informasi'],
            ['nim' => '240002', 'nama' => 'Desak Made Citra', 'angkatan' => 2024, 'jurusan' => 'Teknik Elektro'],
            ['nim' => '240003', 'nama' => 'Nengah Aditya', 'angkatan' => 2024, 'jurusan' => 'Akuntansi'],
        ];

        foreach ($rows as $row) {
            Mahasiswa::firstOrCreate(['nim' => $row['nim']], $row);
        }
    }
}
