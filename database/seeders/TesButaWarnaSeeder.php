<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Question;
use Illuminate\Database\Seeder;

/**
 * Menambahkan asesmen Tes Buta Warna (metode Ishihara) beserta 10 kartu soal.
 */
class TesButaWarnaSeeder extends Seeder
{
    public function run(): void
    {
        $urutan = ((int) Assessment::where('kode', '!=', 'buta-warna')->max('urutan')) + 1;

        $asesmen = Assessment::updateOrCreate(
            ['kode' => 'buta-warna'],
            [
                'nama'          => 'Tes Buta Warna',
                'deskripsi'     => 'Pemeriksaan penglihatan warna menggunakan 10 kartu Ishihara.',
                'jenis'         => 'cbt',
                'durasi_menit'  => 10,
                'jumlah_tampil' => 10,
                'acak_soal'     => false,
                'acak_opsi'     => true,
                'urutan'        => $urutan,
                'aktif'         => true,
                'dibuka'        => true,
            ]
        );

        $kartu = [
            [1,  'plate-01.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['12', '15', '21', 'Tidak terlihat angka'], '12'],
            [2,  'plate-02.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['8', '3', '6', 'Tidak terlihat angka'], '8'],
            [3,  'plate-03.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['6', '5', '8', 'Tidak terlihat angka'], '6'],
            [4,  'plate-04.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['29', '70', '20', 'Tidak terlihat angka'], '29'],
            [5,  'plate-05.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['57', '35', '51', 'Tidak terlihat angka'], '57'],
            [6,  'plate-06.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['5', '2', '6', 'Tidak terlihat angka'], '5'],
            [7,  'plate-07.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['3', '5', '8', 'Tidak terlihat angka'], '3'],
            [8,  'plate-08.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['15', '17', '13', 'Tidak terlihat angka'], '15'],
            [9,  'plate-09.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['74', '21', '71', 'Tidak terlihat angka'], '74'],
            [10, 'plate-10.png', 'Angka berapakah yang terlihat pada kartu Ishihara di atas?', ['42', '4', '2', 'Tidak terlihat angka'], '42'],
        ];

        foreach ($kartu as [$no, $file, $teks, $opsi, $jawaban]) {
            Question::updateOrCreate(
                ['assessment_id' => $asesmen->id, 'no' => $no],
                [
                    'teks'    => $teks,
                    'gambar'  => 'images/ishihara/' . $file,
                    'opsi'    => $opsi,
                    'jawaban' => $jawaban,
                    'aktif'   => true,
                ]
            );
        }

        $this->command?->info('  Tes Buta Warna: 10 kartu Ishihara siap digunakan.');
    }
}
