<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\CarbonImmutable;

/**
 * Asesmen (CBT, Minat & Bakat) beserta JADWAL BUKA-TUTUP-nya.
 *
 * Ada dua hal yang sering tertukar, jadi dibedakan tegas:
 *
 *   aktif   -> apakah asesmen ini bagian dari paket seleksi
 *              (dipakai dashboard, halaman hasil, hitungan "semua selesai")
 *   dibuka  -> apakah peserta boleh MASUK dan mengerjakan SEKARANG
 *              (dikendalikan panitia, bisa juga lewat jadwal)
 *
 * Panitia boleh menutup ujian di luar jam tes tanpa menghapus asesmen dari
 * daftar — cukup matikan sakelar `dibuka`.
 */
class Assessment extends Model
{
    protected $fillable = [
        'kode', 'nama', 'deskripsi', 'jenis', 'durasi_menit',
        'jumlah_tampil', 'acak_soal', 'acak_opsi', 'urutan', 'aktif',
        'dibuka', 'mulai_at', 'selesai_at',
    ];

    protected $casts = [
        'aktif'        => 'boolean',
        'dibuka'       => 'boolean',
        'acak_soal'    => 'boolean',
        'acak_opsi'    => 'boolean',
        'jumlah_tampil' => 'integer',
        'mulai_at'     => 'datetime',
        'selesai_at'   => 'datetime',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('no');
    }

    /**
     * Soal yang boleh diundi untuk peserta: hanya yang aktif.
     *
     * Dipakai saat membuat percobaan baru, sehingga soal yang dinonaktifkan
     * panitia tidak akan muncul lagi — tanpa menghapus riwayat jawaban lama.
     */
    public function soalAktif(): HasMany
    {
        return $this->hasMany(Question::class)->where('aktif', true)->orderBy('no');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true)->orderBy('urutan');
    }

    /**
     * Asesmen yang sakelar jadwalnya sedang terbuka.
     * Dipakai untuk daftar "boleh dikerjakan sekarang".
     */
    public function scopeDibuka($q)
    {
        return $q->where('aktif', true)
            ->where('dibuka', true)
            ->where(fn ($w) => $w->whereNull('mulai_at')->orWhere('mulai_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('selesai_at')->orWhere('selesai_at', '>=', now()))
            ->orderBy('urutan');
    }

    public static function byKode(string $kode): self
    {
        return static::where('kode', $kode)->firstOrFail();
    }

    /** URL halaman ujian untuk asesmen ini (mendukung asesmen dinamis). */
    public function urlKerjakan(): string
    {
        if (\Illuminate\Support\Facades\Route::has('asesmen.' . $this->kode)) {
            return route('asesmen.' . $this->kode);
        }

        return route('asesmen.mulai', $this->kode);
    }

    public function getIsSkalaAttribute(): bool
    {
        return $this->jenis === 'skala';
    }

    /* ==================== JADWAL BUKA / TUTUP ==================== */

    /**
     * Status jadwal pada waktu tertentu.
     *
     *   'belum'   -> jadwal belum tiba
     *   'dibuka'  -> peserta boleh mengerjakan
     *   'ditutup' -> sakelar mati, jadwal lewat, atau asesmen nonaktif
     */
    public function statusJadwal(?CarbonImmutable $saat = null): string
    {
        $saat ??= CarbonImmutable::now();

        if (! $this->aktif || ! $this->dibuka) {
            return 'ditutup';
        }

        if ($this->mulai_at && $saat->lt($this->mulai_at)) {
            return 'belum';
        }

        if ($this->selesai_at && $saat->gt($this->selesai_at)) {
            return 'ditutup';
        }

        return 'dibuka';
    }

    /** Pintasan yang dipakai view & controller. */
    public function sedangDibuka(?CarbonImmutable $saat = null): bool
    {
        return $this->statusJadwal($saat) === 'dibuka';
    }

    public function labelJadwal(?CarbonImmutable $saat = null): string
    {
        return match ($this->statusJadwal($saat)) {
            'dibuka' => 'Sedang dibuka',
            'belum'  => 'Belum dibuka',
            default  => 'Ditutup',
        };
    }

    /**
     * Pintasan untuk view: {{ $a->label_jadwal }}.
     *
     * View memakai bentuk properti (bukan $a->labelJadwal()) agar ringkas.
     * Tanpa accessor ini badge status akan tampil kosong tanpa error apa pun
     * — jenis kesalahan yang sulit terlihat.
     */
    public function getLabelJadwalAttribute(): string
    {
        return $this->labelJadwal();
    }

    public function getToneJadwalAttribute(): string
    {
        return $this->toneJadwal();
    }

    public function toneJadwal(?CarbonImmutable $saat = null): string
    {
        return match ($this->statusJadwal($saat)) {
            'dibuka' => 'success',
            'belum'  => 'warning',
            default  => 'muted',
        };
    }

    /**
     * Kapan dibuka / ditutup, untuk ditampilkan ke peserta.
     * Contoh: "23 Des 2026, 08.00 – 12.00 WIB".
     */
    public function getJadwalTeksAttribute(): string
    {
        $buka  = $this->mulai_at;
        $tutup = $this->selesai_at;

        if (! $buka && ! $tutup) {
            return 'Menunggu panitia membuka akses';
        }

        if ($buka && $tutup) {
            return $buka->translatedFormat('j M Y, H.i')
                . ' – '
                . ($buka->isSameDay($tutup)
                    ? $tutup->format('H.i')
                    : $tutup->translatedFormat('j M Y, H.i'))
                . ' WIB';
        }

        return $buka
            ? 'Dibuka ' . $buka->translatedFormat('j M Y, H.i') . ' WIB'
            : 'Ditutup ' . $tutup->translatedFormat('j M Y, H.i') . ' WIB';
    }

    /**
     * Peserta yang sedang mengerjakan boleh menyelesaikan walau jadwal
     * baru saja ditutup — toleransi mencegah jawaban hilang karena panitia
     * menekan tombol tutup beberapa detik lebih awal.
     */
    public function masihBolehMenyelesaikan(?Attempt $att, int $toleransiMenit = 10): bool
    {
        if (! $att || $att->status !== 'jalan') {
            return false;
        }

        $batas = $this->selesai_at?->copy()->addMinutes($toleransiMenit);

        return $batas ? now()->lte($batas) : false;
    }

    /** Sebutan jenis asesmen untuk tampilan panel. */
    public function labelJenis(): string
    {
        return match ($this->jenis) {
            'skala'  => 'Minat Bakat',
            'umum'   => 'Pengetahuan Umum',
            'cbt'    => 'CBT',
            default  => ucfirst((string) $this->jenis),
        };
    }

    /**
     * Jumlah soal yang ditampilkan ke peserta.
     * Hanya menghitung soal AKTIF: soal yang dinonaktifkan panitia tidak
     * boleh ikut menentukan kuota undian.
     */
    public function getJumlahSoalAttribute(): int
    {
        $tersedia = $this->soalAktif()->count();

        return $this->jumlah_tampil > 0
            ? min($this->jumlah_tampil, $tersedia)
            : $tersedia;
    }
}
