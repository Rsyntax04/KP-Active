<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Jenis_Surat extends Seeder
{
    public function run(): void
    {
        DB::table('jenis_surat')->insert([

        [
            'kode_surat' => 'PERJALANAN_DINAS',
            'nama_jenis' => 'Surat Penugasan Perjalanan Dinas',
        ],
        [
            'kode_surat' => 'KARYA_ILMIAH',
            'nama_jenis' => 'Surat Penugasan Menghasilkan Karya Ilmiah',
        ],
        [
            'kode_surat' => 'PENGABDIAN',
            'nama_jenis' => 'Surat Penugasan Pengabdian Masyarakat',
        ],
        [
            'kode_surat' => 'PENGEMBANGAN_DIRI',
            'nama_jenis' => 'Surat Penugasan Pengembangan Diri',
        ],
        [
            'kode_surat' => 'KEPANITIAAN',
            'nama_jenis' => 'Surat Penugasan Kepanitiaan',
        ],
        [
            'kode_surat' => 'KEANGGOTAAN_PROFESI',
            'nama_jenis' => 'Keanggotaan Profesi',
        ],
        [
            'kode_surat' => 'PENELITIAN',
            'nama_jenis' => 'Surat Penelitian',
        ],

        ]);
    }
}