<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\PesertaCbt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gerbang jadwal CBT.
 *
 * Inti aturan yang diuji: panitia memegang satu sakelar. Selama sakelar
 * mati, TIDAK SATU PUN jalan masuk ke halaman ujian boleh berhasil —
 * termasuk tautan langsung ke /asesmen/cbt yang mungkin sudah tersebar.
 */
class GerbangCbtTest extends TestCase
{
    use RefreshDatabase;

    private function asesmen(bool $dibuka = false, array $extra = []): Assessment
    {
        $a = Assessment::create([
            'kode' => 'cbt', 'nama' => 'Tes CBT', 'jenis' => 'cbt',
            'urutan' => 1, 'durasi_menit' => 30, 'jumlah_tampil' => 1,
            'acak_soal' => false, 'acak_opsi' => false, 'aktif' => true,
            'dibuka' => $dibuka,
        ] + $extra);

        Question::create([
            'assessment_id' => $a->id, 'no' => 1,
            'teks' => 'Berapa 2 + 2?',
            'opsi' => ['3', '4'], 'jawaban' => '4', 'aktif' => true,
        ]);

        return $a;
    }

    /** Peserta yang sudah mengisi identitas saat CBT dibuka. */
    private function peserta(?Assessment $a = null): User
    {
        $u = User::create([
            'name' => 'Peserta Uji', 'email' => 'gerbang@uji.test',
            'password' => bcrypt('x'), 'role' => User::ROLE_PESERTA,
        ]);

        PesertaCbt::create([
            'nama' => 'Peserta Uji', 'nisn' => '1234567890',
            'sekolah_asal' => 'SMP Uji', 'telepon' => '08123456789',
            'status' => 'menunggu', 'user_id' => $u->id,
        ]);

        return $u;
    }

    /* ---------------- Halaman ujian terkunci ---------------- */

    public function test_halaman_ujian_dialihkan_saat_akses_ditutup(): void
    {
        $this->asesmen(false);

        $this->actingAs($this->peserta())
            ->get('/asesmen/cbt')
            ->assertRedirect(route('asesmen.ditutup', 'cbt'));
    }

    public function test_halaman_ujian_terbuka_saat_panitia_membuka_akses(): void
    {
        $this->asesmen(true);

        $this->actingAs($this->peserta())
            ->get('/asesmen/cbt')
            ->assertOk();
    }

    public function test_jadwal_belum_tiba_tidak_membuka_halaman(): void
    {
        $this->asesmen(true, ['mulai_at' => now()->addHour()]);

        $this->actingAs($this->peserta())
            ->get('/asesmen/cbt')
            ->assertRedirect(route('asesmen.ditutup', 'cbt'));
    }

    public function test_jadwal_sudah_lewat_menutup_halaman(): void
    {
        $this->asesmen(true, ['selesai_at' => now()->subHour()]);

        $this->actingAs($this->peserta())
            ->get('/asesmen/cbt')
            ->assertRedirect(route('asesmen.ditutup', 'cbt'));
    }

    public function test_di_dalam_rentang_jadwal_halaman_terbuka(): void
    {
        $this->asesmen(true, [
            'mulai_at' => now()->subHour(),
            'selesai_at' => now()->addHour(),
        ]);

        $this->actingAs($this->peserta())
            ->get('/asesmen/cbt')
            ->assertOk();
    }

    /* ---------------- Menyimpan jawaban ikut terkunci ---------------- */

    public function test_jawaban_ditolak_setelah_akses_ditutup(): void
    {
        $a = $this->asesmen(true);
        $user = $this->peserta();

        $this->actingAs($user)->get('/asesmen/cbt')->assertOk();

        // Panitia menutup akses di tengah pengerjaan.
        $a->update(['dibuka' => false, 'selesai_at' => now()->subMinutes(30)]);

        $q = Question::where('assessment_id', $a->id)->first();

        $this->actingAs($user)->postJson('/asesmen/cbt/simpan', [
            'question_id' => $q->id,
            'jawaban' => '4',
        ])->assertStatus(423);
    }

    public function test_peserta_yang_sedang_mengerjakan_masih_boleh_menjawab_dalam_tenggang(): void
    {
        $a = $this->asesmen(true);
        $user = $this->peserta();

        $this->actingAs($user)->get('/asesmen/cbt')->assertOk();

        // Ditutup 1 menit lalu — masih dalam masa tenggang 10 menit.
        $a->update(['dibuka' => false, 'selesai_at' => now()->subMinute()]);

        $q = Question::where('assessment_id', $a->id)->first();

        $this->actingAs($user)->postJson('/asesmen/cbt/simpan', [
            'question_id' => $q->id,
            'jawaban' => '4',
        ])->assertOk();
    }

    /* ---------------- Sakelar panitia ---------------- */

    public function test_panitia_dapat_membuka_dan_menutup_akses(): void
    {
        $a = $this->asesmen(false);

        $admin = User::create([
            'name' => 'Panitia', 'email' => 'panitia@uji.test',
            'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN_SPMB,
        ]);

        $this->actingAs($admin)
            ->post(route('spmb.bank-soal.buka', $a))
            ->assertRedirect();

        $this->assertTrue($a->fresh()->sedangDibuka());

        $this->actingAs($admin)
            ->post(route('spmb.bank-soal.buka', $a))
            ->assertRedirect();

        $this->assertFalse($a->fresh()->sedangDibuka());
    }

    public function test_peserta_tidak_dapat_menekan_sakelar(): void
    {
        $a = $this->asesmen(false);

        $this->actingAs($this->peserta())
            ->post(route('spmb.bank-soal.buka', $a))
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($a->fresh()->sedangDibuka());
    }

    /* ---------------- Label status ---------------- */

    public function test_label_jadwal_mengikuti_keadaan(): void
    {
        $this->assertSame('ditutup', $this->asesmen(false)->statusJadwal());

        $this->assertSame('dibuka', Assessment::create([
            'kode' => 'x1', 'nama' => 'X', 'jenis' => 'cbt', 'urutan' => 1,
            'durasi_menit' => 10, 'jumlah_tampil' => 0, 'aktif' => true, 'dibuka' => true,
        ])->statusJadwal());

        $this->assertSame('belum', Assessment::create([
            'kode' => 'x2', 'nama' => 'X', 'jenis' => 'cbt', 'urutan' => 1,
            'durasi_menit' => 10, 'jumlah_tampil' => 0, 'aktif' => true,
            'dibuka' => true, 'mulai_at' => now()->addDay(),
        ])->statusJadwal());
    }

    public function test_buka_tutup_buka_ulang_tetap_bisa_dibuka_lagi(): void
    {
        $a = $this->asesmen(false);
        $admin = User::create([
            'name' => 'Panitia', 'email' => 'panitia2@uji.test',
            'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN_SPMB,
        ]);

        // buka
        $this->actingAs($admin)->post(route('spmb.bank-soal.buka', $a));
        $this->assertTrue($a->fresh()->sedangDibuka(), 'Setelah dibuka seharusnya terbuka.');

        // tutup
        $this->actingAs($admin)->post(route('spmb.bank-soal.buka', $a));
        $this->assertFalse($a->fresh()->sedangDibuka());

        // buka lagi (hari tes berikutnya)
        $this->actingAs($admin)->post(route('spmb.bank-soal.buka', $a));
        $this->assertTrue($a->fresh()->sedangDibuka(), 'Setelah dibuka ulang seharusnya terbuka lagi.');
    }
}
