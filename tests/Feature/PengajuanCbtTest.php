<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\PesertaCbt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alur CBT tanpa kode akses.
 *
 * Yang dijaga di sini:
 *   - saat sakelar DIBUKA: peserta cukup isi identitas lalu langsung ujian
 *   - saat sakelar DITUTUP: /cbt hanya menampilkan "CBT sedang ditutup"
 *   - data peserta terkumpul di panel panitia, panitia yang menentukan
 *     lolos / tidak lolos
 */
class PengajuanCbtTest extends TestCase
{
    use RefreshDatabase;

    private function asesmen(bool $dibuka = true): Assessment
    {
        $a = Assessment::create([
            'kode' => 'cbt', 'nama' => 'Tes CBT', 'jenis' => 'cbt',
            'urutan' => 1, 'durasi_menit' => 30, 'jumlah_tampil' => 1,
            'acak_soal' => false, 'acak_opsi' => false,
            'aktif' => true, 'dibuka' => $dibuka,
        ]);

        Question::create([
            'assessment_id' => $a->id, 'no' => 1,
            'teks' => 'Berapa 2 + 2?',
            'opsi' => ['3', '4'], 'jawaban' => '4', 'aktif' => true,
        ]);

        return $a;
    }

    private function panitia(): User
    {
        return User::create([
            'name' => 'Panitia', 'email' => 'panitia@uji.test',
            'password' => bcrypt('x'), 'role' => User::ROLE_ADMIN_SPMB,
        ]);
    }

    private function isiFormulir(array $ganti = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('cbt.ajukan'), $ganti + [
            'nama' => 'Budi Santoso',
            'nisn' => '9876543210',
            'sekolah_asal' => 'SMP Negeri 1',
            'telepon' => '081298765432',
            'jurusan' => 'tjkt',
        ]);
    }

    /* ---------------- Saat sakelar ditutup ---------------- */

    public function test_halaman_cbt_saat_ditutup_hanya_menampilkan_pesan_ditutup(): void
    {
        $this->asesmen(false);

        $this->get(route('cbt.masuk'))
            ->assertOk()
            ->assertSee('CBT sedang ditutup')
            ->assertDontSee('name="nisn"', false)
            ->assertDontSee('Mulai mengerjakan');
    }

    public function test_formulir_ditolak_saat_sakelar_ditutup(): void
    {
        $this->asesmen(false);

        $this->isiFormulir()->assertRedirect(route('cbt.masuk'));

        $this->assertSame(0, PesertaCbt::count(), 'Tidak boleh ada baris peserta saat CBT ditutup.');
        $this->assertGuest();
    }

    /* ---------------- Saat sakelar dibuka ---------------- */

    public function test_halaman_cbt_saat_dibuka_menampilkan_formulir_identitas(): void
    {
        $this->asesmen(true);

        $this->get(route('cbt.masuk'))
            ->assertOk()
            ->assertSee('name="nama"', false)
            ->assertSee('name="nisn"', false)
            ->assertDontSee('kode_akses', false);
    }

    public function test_mengisi_identitas_langsung_masuk_ujian_tanpa_kode_akses(): void
    {
        $this->asesmen(true);

        $this->isiFormulir()->assertRedirect(route('asesmen.cbt'));

        $p = PesertaCbt::firstWhere('nisn', '9876543210');

        $this->assertNotNull($p, 'Data peserta harus tercatat.');
        $this->assertSame('menunggu', $p->status);
        $this->assertNotNull($p->user_id, 'Akun dibuat saat pendaftaran, bukan sesudah persetujuan.');
        $this->assertAuthenticatedAs($p->user);

        // Halaman ujian benar-benar terbuka.
        $this->get(route('asesmen.cbt'))->assertOk();
    }

    public function test_nisn_sama_tidak_membuat_baris_peserta_ganda(): void
    {
        $this->asesmen(true);

        $this->isiFormulir();
        $userPertama = PesertaCbt::first()->user_id;

        // Keluar lalu isi lagi dengan NISN yang sama.
        $this->post(route('logout'));
        $this->isiFormulir(['nama' => 'Budi Santoso (ulang)']);

        $this->assertSame(1, PesertaCbt::count());
        $this->assertSame($userPertama, PesertaCbt::first()->user_id);
    }

    public function test_nisn_harus_sepuluh_angka(): void
    {
        $this->asesmen(true);

        $this->isiFormulir(['nisn' => '123'])->assertSessionHasErrors('nisn');
    }

    /* ---------------- Keputusan panitia: lolos / tidak lolos ---------------- */

    public function test_panitia_menetapkan_lolos(): void
    {
        $this->asesmen(true);
        $this->isiFormulir();

        $p = PesertaCbt::first();

        $this->actingAs($this->panitia())
            ->post(route('spmb.peserta-cbt.putuskan', $p), ['keputusan' => 'lolos'])
            ->assertRedirect();

        $p->refresh();

        $this->assertSame('lolos', $p->status);
        $this->assertNotNull($p->diputuskan_at);
        $this->assertSame('Lolos', $p->status_label);
    }

    public function test_panitia_menetapkan_tidak_lolos_dengan_catatan(): void
    {
        $this->asesmen(true);
        $this->isiFormulir();

        $p = PesertaCbt::first();

        $this->actingAs($this->panitia())
            ->post(route('spmb.peserta-cbt.putuskan', $p), [
                'keputusan' => 'tidak_lolos',
                'catatan'   => 'Skor di bawah ambang.',
            ]);

        $p->refresh();

        $this->assertSame('tidak_lolos', $p->status);
        $this->assertSame('Skor di bawah ambang.', $p->catatan);
    }

    public function test_keputusan_bisa_dibatalkan(): void
    {
        $this->asesmen(true);
        $this->isiFormulir();

        $p = PesertaCbt::first();
        $p->lolos();

        $this->actingAs($this->panitia())
            ->post(route('spmb.peserta-cbt.putuskan', $p), ['keputusan' => 'menunggu']);

        $p->refresh();

        $this->assertSame('menunggu', $p->status);
        $this->assertNull($p->diputuskan_at);
    }

    public function test_peserta_tidak_dapat_menentukan_hasil_dirinya_sendiri(): void
    {
        $this->asesmen(true);
        $this->isiFormulir();

        $p = PesertaCbt::first();

        $this->actingAs($p->user)
            ->post(route('spmb.peserta-cbt.putuskan', $p), ['keputusan' => 'lolos'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('menunggu', $p->fresh()->status);
    }

    /* ---------------- Cek hasil oleh peserta ---------------- */

    public function test_peserta_bisa_melihat_keputusan_lewat_nisn(): void
    {
        $this->asesmen(true);
        $this->isiFormulir();

        $p = PesertaCbt::first();
        $p->lolos();

        $this->post(route('cbt.cek-status'), ['nisn' => $p->nisn])
            ->assertRedirect(route('cbt.status'));

        $this->get(route('cbt.status'))
            ->assertOk()
            ->assertSee('LOLOS');
    }
}
