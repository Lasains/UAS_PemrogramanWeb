<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $letterTypes = [
            [
                'code' => 'KTP',
                'name' => 'Surat Pengantar Penerbitan/Penggantian KTP',
                'requirements_text' => "1. Foto/Scan Kartu Keluarga (KK)\n2. Foto/Scan KTP Lama (jika penggantian/rusak)\n3. Pasfoto terbaru",
            ],
            [
                'code' => 'KK',
                'name' => 'Surat Pengantar Pembuatan/Perubahan Kartu Keluarga (KK)',
                'requirements_text' => "1. Foto/Scan KK Lama (jika perubahan)\n2. Foto/Scan Buku Nikah / Akta Perkawinan (jika penambahan pasangan)\n3. Foto/Scan Akta Kelahiran (jika penambahan anak)",
            ],
            [
                'code' => 'SKCK',
                'name' => 'Surat Pengantar Catatan Kepolisian (SKCK)',
                'requirements_text' => "1. Foto/Scan KTP Pemohon\n2. Foto/Scan Kartu Keluarga (KK)\n3. Foto/Scan Akta Kelahiran\n4. Pasfoto 4x6 latar merah",
            ],
            [
                'code' => 'DOMISILI',
                'name' => 'Surat Keterangan Domisili Tempat Tinggal',
                'requirements_text' => "1. Foto/Scan KTP Pemohon\n2. Foto/Scan Kartu Keluarga (KK)\n3. Surat bukti kepemilikan/sewa tempat tinggal",
            ],
            [
                'code' => 'SKTM',
                'name' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'requirements_text' => "1. Foto/Scan KTP Pemohon\n2. Foto/Scan Kartu Keluarga (KK)\n3. Surat pernyataan tidak mampu bermaterai",
            ],
            [
                'code' => 'SKU',
                'name' => 'Surat Keterangan Usaha (SKU)',
                'requirements_text' => "1. Foto/Scan KTP Pemohon\n2. Foto/Scan Kartu Keluarga (KK)\n3. Foto tempat usaha / bukti kegiatan usaha",
            ],
            [
                'code' => 'KELAHIRAN',
                'name' => 'Surat Keterangan Kelahiran',
                'requirements_text' => "1. Surat keterangan lahir dari Bidan/RS\n2. Foto/Scan KTP Orang Tua & KK\n3. Buku Nikah Orang Tua",
            ],
            [
                'code' => 'KEMATIAN',
                'name' => 'Surat Keterangan Kematian',
                'requirements_text' => "1. Surat keterangan kematian dari RS/Puskesmas\n2. Foto/Scan KTP & KK Jenazah\n3. Foto/Scan KTP Pelapor",
            ],
            [
                'code' => 'NIKAH',
                'name' => 'Surat Pengantar Nikah (N1-N4)',
                'requirements_text' => "1. Foto/Scan KTP & KK Calon Pengantin\n2. Foto/Scan Akta Kelahiran & Ijazah\n3. Pasfoto berdampingan background biru",
            ],
        ];

        foreach ($letterTypes as $type) {
            LetterType::updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'requirements_text' => $type['requirements_text'],
                ]
            );
        }
    }
}
