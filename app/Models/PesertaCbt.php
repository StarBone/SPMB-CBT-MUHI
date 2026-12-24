<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Peserta Tes CBT.
 *
 * Tanpa kode akses: peserta cukup mengisi identitas saat panitia membuka
 * sakelar CBT, lalu langsung mengerjakan. Baris di sini adalah kumpulan
 * data peserta yang dilihat panitia di panel — lengkap dengan skornya —
 * untuk diputuskan LOLOS atau TIDAK LOLOS.
 *
 * Status:
 *   menunggu    -> sudah ikut tes, belum diputuskan panitia
 *   lolos       -> panitia menyatakan lolos
 *   tidak_lolos -> panitia menyatakan tidak lolos
 */
class PesertaCbt extends Model
{
    protected $table = 'peserta_cbts';

    protected $fillable = [
        'nama', 'nisn', 'sekolah_asal', 'jurusan', 'telepon', 'email',
        'catatan', 'status', 'user_id', 'diputuskan_at',
    ];

    protected $casts = [
        'diputuskan_at' => 'datetime',
    ];

    public const STATUS = [
        'menunggu'    => 'Belum diputuskan',
        'lolos'       => 'Lolos',
        'tidak_lolos' => 'Tidak lolos',
    ];

    public const STATUS_TONE = [
        'menunggu'    => 'warning',
        'lolos'       => 'success',
        'tidak_lolos' => 'danger',
    ];

    /* ---------------- Relasi ---------------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ---------------- Label ---------------- */

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONE[$this->status] ?? 'info';
    }

    public function getJurusanLabelAttribute(): string
    {
        return Pendaftar::JURUSAN[$this->jurusan] ?? '—';
    }

    /** Apakah peserta ini sudah selesai mengerjakan CBT? */
    public function sudahSelesai(): bool
    {
        if (! $this->user_id) {
            return false;
        }

        return Attempt::where('user_id', $this->user_id)
            ->whereHas('assessment', fn ($q) => $q->where('kode', 'cbt'))
            ->whereIn('status', ['selesai', 'habis'])
            ->exists();
    }

    /** Percobaan CBT terakhir milik peserta ini (bila ada). */
    public function attemptCbt(): ?Attempt
    {
        if (! $this->user_id) {
            return null;
        }

        return Attempt::where('user_id', $this->user_id)
            ->whereHas('assessment', fn ($q) => $q->where('kode', 'cbt'))
            ->latest()
            ->first();
    }

    /* ---------------- Scope ---------------- */

    public function scopeStatus(Builder $q, ?string $status): Builder
    {
        return $status && isset(self::STATUS[$status]) ? $q->where('status', $status) : $q;
    }

    public function scopeCari(Builder $q, ?string $term): Builder
    {
        if (! $term) {
            return $q;
        }

        return $q->where(fn ($w) => $w
            ->where('nama', 'like', "%{$term}%")
            ->orWhere('nisn', 'like', "%{$term}%")
            ->orWhere('sekolah_asal', 'like', "%{$term}%"));
    }

    /* ---------------- Pendaftaran saat sakelar dibuka ---------------- */

    /**
     * Daftarkan peserta baru: simpan identitas + buat akun login sekaligus.
     *
     * Akun dibuat langsung (bukan seusai persetujuan) karena peserta memang
     * langsung mengerjakan begitu panitia membuka akses. Tanpa kode akses —
     * identitas yang diisi peserta itulah yang menjadi data peserta tes.
     */
    public static function daftar(array $data): self
    {
        return DB::transaction(function () use ($data) {
            /** @var self $p */
            $p = static::create($data + ['status' => 'menunggu']);

            $p->user_id = $p->buatAkun()->id;
            $p->save();

            return $p;
        });
    }

    /**
     * Akun login untuk peserta.
     *
     * Bila email yang diisi sudah dipakai akun peserta (mis. ia juga
     * mendaftar SPMB), akun itu dipakai ulang supaya tidak ada dua akun
     * untuk satu orang. Selain itu dibuat akun baru dengan email internal.
     */
    public function buatAkun(): User
    {
        if ($this->user_id) {
            return User::findOrFail($this->user_id);
        }

        $email = trim((string) $this->email);

        if ($email !== '') {
            $ada = User::where('email', $email)->first();

            if ($ada && $ada->isPeserta()) {
                return $ada;
            }
        }

        if ($email === '' || User::where('email', $email)->exists()) {
            // NISN unik, jadi alamat internal ini juga unik.
            $email = 'cbt.' . $this->nisn . '@sekolah.local';
        }

        return User::create([
            'name'     => $this->nama,
            'email'    => $email,
            'password' => Hash::make(Str::random(40)), // masuk lewat formulir CBT
            'role'     => User::ROLE_PESERTA,
        ]);
    }

    /* ---------------- Keputusan panitia ---------------- */

    /** Panitia menyatakan lolos. */
    public function lolos(?string $catatan = null): void
    {
        $this->forceFill([
            'status'        => 'lolos',
            'catatan'       => $catatan,
            'diputuskan_at' => now(),
        ])->save();
    }

    /** Panitia menyatakan tidak lolos. */
    public function tidakLolos(?string $catatan = null): void
    {
        $this->forceFill([
            'status'        => 'tidak_lolos',
            'catatan'       => $catatan,
            'diputuskan_at' => now(),
        ])->save();
    }

    /** Kembalikan keputusan ke "belum diputuskan". */
    public function tunggu(): void
    {
        $this->forceFill([
            'status'        => 'menunggu',
            'catatan'       => null,
            'diputuskan_at' => null,
        ])->save();
    }
}
