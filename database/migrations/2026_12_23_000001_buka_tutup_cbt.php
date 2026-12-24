<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buka/tutup akses CBT oleh panitia + pengajuan peserta CBT.
 *
 * 1. Tiga kolom baru pada `assessments` sebagai sakelar jadwal tes:
 *      dibuka     : sakelar utama yang ditekan panitia
 *      mulai_at   : opsional — jadwal buka otomatis
 *      selesai_at : opsional — jadwal tutup otomatis
 *
 *    Status dibaca lewat Assessment::statusJadwal():
 *      'belum'   -> belum masuk jadwal
 *      'dibuka'  -> boleh dikerjakan
 *      'ditutup' -> sakelar mati, atau jadwal sudah lewat
 *
 * 2. Tabel `peserta_cbts` — pengganti akun CBT lama.
 *
 *    Peserta mengisi formulir (nama, NISN, sekolah asal, dst.), lalu panitia
 *    menyetujui atau menolak. Saat disetujui, sistem membuat kode akses dan
 *    akun login supaya peserta bisa masuk ke halaman ujian.
 *
 *    Akun TIDAK dibuat saat pengajuan — supaya orang luar tidak bisa
 *    membanjiri tabel users hanya dengan mengirim formulir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $t) {
            $t->boolean('dibuka')->default(false)->after('aktif');
            $t->timestamp('mulai_at')->nullable()->after('dibuka');
            $t->timestamp('selesai_at')->nullable()->after('mulai_at');
        });

        Schema::create('peserta_cbts', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 120);
            $t->string('nisn', 20)->unique();
            $t->string('sekolah_asal', 150);
            $t->string('jurusan', 20)->nullable();       // tjkt | manajemen
            $t->string('telepon', 20)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('catatan', 300)->nullable();      // alasan penolakan
            $t->string('status', 16)->default('menunggu'); // menunggu | disetujui | ditolak
            $t->string('kode_akses', 24)->nullable()->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('diverifikasi_at')->nullable();
            $t->timestamps();

            $t->index('status');
        });

        // Jaga perilaku yang sudah berjalan: asesmen yang selama ini aktif
        // dibiarkan terbuka. Panitia tinggal menutupnya saat di luar jadwal.
        \Illuminate\Support\Facades\DB::table('assessments')
            ->where('aktif', true)
            ->update(['dibuka' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('peserta_cbts');

        Schema::table('assessments', function (Blueprint $t) {
            $t->dropColumn(['dibuka', 'mulai_at', 'selesai_at']);
        });
    }
};
