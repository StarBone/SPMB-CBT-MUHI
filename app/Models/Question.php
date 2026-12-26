<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    protected $fillable = ['assessment_id', 'no', 'teks', 'gambar', 'opsi', 'jawaban', 'dimensi', 'aktif'];

    protected $casts = ['opsi' => 'array', 'aktif' => 'boolean'];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /** URL gambar soal (jika ada). */
    public function gambarUrl(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        if (str_starts_with($this->gambar, 'images/')) {
            return asset($this->gambar);
        }

        return Storage::disk('public')->url($this->gambar);
    }

    /** Opsi sebagai array pasangan [kode, teks] */
    public function opsiList(): array
    {
        return is_array($this->opsi) ? $this->opsi : [];
    }
}
