<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\PesertaCbt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pintu masuk Tes CBT.
 *
 * Alurnya sekarang TANPA kode akses:
 *   1. Panitia membuka sakelar CBT (kolom `dibuka` di assessments).
 *   2. Peserta membuka /cbt -> mengisi identitas (nama, NISN, sekolah, dst.)
 *   3. Kirim -> akun dibuat, langsung masuk ke halaman ujian.
 *   4. Setelah selesai, data peserta + skornya terkumpul di panel panitia
 *      (/panel-spmb/peserta-cbt). Panitia yang menentukan lolos / tidak.
 *
 * Saat sakelar DITUTUP, /cbt hanya menampilkan "CBT sedang ditutup" —
 * formulir, login, dan tautan ujian semuanya tidak bisa diakses.
 */
class CbtController extends Controller
{
    /** Kunci asesmen yang dipakai pintu ini. */
    private const KODE = 'cbt';

    /** Sesi penyimpan NISN untuk halaman cek hasil. */
    private const SESI_CARI = 'cbt_cari';

    private function asesmen(): Assessment
    {
        return Assessment::byKode(self::KODE);
    }

    /* ==================== HALAMAN CBT ==================== */

    /**
     * Halaman CBT.
     *
     * Ditutup  -> hanya "CBT sedang ditutup" (tidak ada formulir/tombol).
     * Dibuka   -> formulir identitas, atau langsung ke ujian bila peserta
     *             sudah masuk akun.
     */
    public function masuk(Request $request)
    {
        $a = $this->asesmen();

        if (! $a->sedangDibuka()) {
            return view('cbt.tutup', ['a' => $a]);
        }

        // Sudah login sebagai peserta -> langsung ke halaman ujian.
        if (Auth::check() && Auth::user()->isPeserta()) {
            return redirect()->route('asesmen.' . $a->kode);
        }

        return view('cbt.formulir', [
            'a'       => $a,
            'jurusan' => \App\Models\Pendaftar::JURUSAN,
        ]);
    }

    /** Alias formulir — bila tertutup pun tetap diarahkan ke halaman tutup. */
    public function formulir()
    {
        return $this->masuk(request());
    }

    /**
     * Simpan identitas lalu langsung masuk ujian.
     *
     * Tidak ada kode akses dan tidak ada antrean persetujuan: begitu
     * formulir dikirim, peserta langsung diarahkan ke halaman ujian.
     * NISN dipakai sebagai kunci agar satu orang tidak menghasilkan dua
     * baris peserta.
     */
    public function ajukan(Request $request)
    {
        $a = $this->asesmen();

        // Jangan pernah menerima pengajuan saat sakelar ditutup.
        if (! $a->sedangDibuka()) {
            return redirect()->route('cbt.masuk');
        }

        $data = $request->validate([
            'nama'         => ['required', 'string', 'max:120'],
            'nisn'         => ['required', 'digits:10'],
            'sekolah_asal' => ['required', 'string', 'max:150'],
            'jurusan'      => ['nullable', 'in:tjkt,manajemen'],
            'telepon'      => ['required', 'string', 'max:20'],
            'email'        => ['nullable', 'email', 'max:120'],
        ], [
            'nisn.digits'           => 'NISN harus terdiri dari 10 angka.',
            'nisn.required'         => 'NISN wajib diisi.',
            'telepon.required'      => 'Nomor WhatsApp wajib diisi agar panitia bisa menghubungi kamu.',
            'sekolah_asal.required' => 'Sekolah asal wajib diisi.',
        ]);

        $p = PesertaCbt::where('nisn', $data['nisn'])->first();

        if ($p) {
            // Sudah pernah mengisi — pakai datanya, jangan bikin baris baru.
            if (! $p->user_id) {
                $p->user_id = $p->buatAkun()->id;
                $p->save();
            }
            $p->fill($data)->save();
        } else {
            $p = PesertaCbt::daftar($data);
        }

        Auth::loginUsingId($p->user_id, true);
        $request->session()->regenerate();
        $request->session()->put(self::SESI_CARI, $p->nisn);

        return redirect()
            ->route('asesmen.' . $a->kode)
            ->with('success', 'Selamat mengerjakan, ' . $p->nama . '.');
    }

    /* ==================== CEK HASIL ==================== */

    /**
     * Cek keputusan panitia (lolos / tidak lolos) dengan NISN.
     * Halaman ini tetap bisa dibuka walau sakelar CBT sudah ditutup —
     * peserta perlu bisa melihat hasilnya.
     */
    public function status(Request $request)
    {
        $nisn = $request->session()->get(self::SESI_CARI)
            ?? $request->get('nisn');

        $p = $nisn ? PesertaCbt::where('nisn', $nisn)->first() : null;

        return view('cbt.status', [
            'p'    => $p,
            'nisn' => $nisn,
            'a'    => $this->asesmen(),
        ]);
    }

    /** Cek hasil dengan NISN — untuk peserta yang kembali lain waktu. */
    public function cekStatus(Request $request)
    {
        $data = $request->validate([
            'nisn' => ['required', 'digits:10'],
        ], [
            'nisn.digits' => 'NISN harus terdiri dari 10 angka.',
        ]);

        $request->session()->put(self::SESI_CARI, $data['nisn']);

        return redirect()->route('cbt.status');
    }

    /* ==================== PEMERIKSA ==================== */

    /** Kalimat penjelasan singkat untuk halaman "ditutup". */
    public static function pesanJadwal(Assessment $a): string
    {
        return match ($a->statusJadwal()) {
            'belum' => 'Tes dibuka ' . $a->jadwal_teks . '.',
            default => $a->selesai_at
                ? 'Jadwal tes berakhir ' . $a->jadwal_teks . '.'
                : 'Panitia belum membuka jadwal tes.',
        };
    }
}
