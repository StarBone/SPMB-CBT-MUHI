<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CBT tanpa kode akses.
 *
 * Alur baru:
 *   - panitia memegang satu sakelar buka/tutup (kolom `dibuka` di assessments)
 *   - saat dibuka, peserta cukup mengisi identitas lalu langsung mengerjakan
 *   - panitia yang memutuskan hasilnya lolos atau tidak
 *
 * Perubahan tabel:
 *   - buang `kode_akses` beserta indeks uniknya (tidak dipakai lagi)
 *   - `diverifikasi_at` -> `diputuskan_at`
 *   - status: menunggu | lolos | tidak_lolos
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peserta_cbts', function (Blueprint $table) {
            $table->dropUnique('peserta_cbts_kode_akses_unique');
        });

        Schema::table('peserta_cbts', function (Blueprint $table) {
            $table->dropColumn('kode_akses');
            $table->renameColumn('diverifikasi_at', 'diputuskan_at');
        });

        // Nilai status dari alur persetujuan lama tidak berlaku lagi:
        // semua peserta yang sudah masuk dianggap belum diputuskan.
        DB::table('peserta_cbts')->update(['status' => 'menunggu']);
    }

    public function down(): void
    {
        Schema::table('peserta_cbts', function (Blueprint $table) {
            $table->renameColumn('diputuskan_at', 'diverifikasi_at');

            $table->string('kode_akses', 24)->nullable()->unique()->after('status');
        });
    }
};
