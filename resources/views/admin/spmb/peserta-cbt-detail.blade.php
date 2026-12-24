@extends('layouts.admin')

@section('title', 'Peserta ' . $p->nama)
@section('page_title', 'Peserta CBT')
@section('page_subtitle', $p->nama . ' · ' . $p->nisn)

@section('content')

<div class="row-wrap" style="margin-bottom:var(--s4);">
    <a class="btn btn--ghost btn--sm" href="{{ route('spmb.peserta-cbt.index') }}">&larr; Semua peserta</a>
    <a class="btn btn--ghost btn--sm" href="{{ route('spmb.bank-soal.index') }}">Bank soal</a>
</div>

<div class="adm-form">
    <div class="adm-form__main">

        <div class="card">
            <div class="card-head">
                <h2 class="card__title">Identitas peserta</h2>
                <span class="badge badge--{{ $p->status_tone }}">{{ $p->status_label }}</span>
            </div>

            <dl class="adm-meta mt-4">
                <dt>Nama</dt><dd>{{ $p->nama }}</dd>
                <dt>NISN</dt><dd><code>{{ $p->nisn }}</code></dd>
                <dt>Sekolah asal</dt><dd>{{ $p->sekolah_asal }}</dd>
                <dt>Jurusan pilihan</dt><dd>{{ $p->jurusan_label }}</dd>
                <dt>WhatsApp</dt><dd>{{ $p->telepon ?: '—' }}</dd>
                <dt>Email</dt><dd>{{ $p->email ?: '—' }}</dd>
                <dt>Mengisi formulir</dt><dd>{{ $p->created_at?->translatedFormat('j F Y, H.i') }}</dd>
                @if ($p->diputuskan_at)
                    <dt>Diputuskan</dt><dd>{{ $p->diputuskan_at->translatedFormat('j F Y, H.i') }}</dd>
                @endif
            </dl>

            @if ($p->catatan)
                <div class="alert alert--{{ $p->status === 'tidak_lolos' ? 'danger' : 'info' }} mt-4">
                    <strong>Catatan panitia:</strong> {{ $p->catatan }}
                </div>
            @endif
        </div>

        {{-- Hasil pengerjaan --}}
        @php
            $attempts = $p->user_id
                ? \App\Models\Attempt::where('user_id', $p->user_id)->with('assessment')->latest()->get()
                : collect();
        @endphp

        <div class="card mt-4">
            <h2 class="card__title">Hasil pengerjaan</h2>

            @if ($attempts->isEmpty())
                <p class="card__desc mt-2">Peserta ini belum membuka ujian.</p>
            @else
                <div style="overflow-x:auto;" class="mt-3">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Asesmen</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:center;">Soal</th>
                                <th style="text-align:center;">Benar</th>
                                <th style="text-align:center;">Skor</th>
                                <th>Mulai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attempts as $att)
                                <tr>
                                    <td>{{ $att->assessment?->nama ?? '—' }}</td>
                                    <td style="text-align:center;">
                                        <span class="badge badge--{{ $att->status === 'jalan' ? 'warning' : 'success' }}">
                                            {{ ucfirst($att->status) }}
                                        </span>
                                    </td>
                                    <td style="text-align:center;">{{ $att->total_soal }}</td>
                                    <td style="text-align:center;">{{ $att->benar ?? '—' }}</td>
                                    <td style="text-align:center;"><strong>{{ $att->skor ?? '—' }}</strong></td>
                                    <td>{{ $att->mulai_at?->format('d/m/Y H.i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>

    <aside class="adm-form__side">
        <div class="card">
            <h2 class="card__title" style="font-size:var(--fs-sm);">Keputusan panitia</h2>

            <p class="card__desc mt-2" style="font-size:12px;">
                Lihat skor di sebelah kiri, lalu tetapkan peserta ini
                <strong>lolos</strong> atau <strong>tidak lolos</strong>.
            </p>

            <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}" class="mt-4">
                @csrf
                <input type="hidden" name="keputusan" value="lolos">
                <button type="submit" class="btn btn--primary btn--block">Nyatakan LOLOS</button>
            </form>

            <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}" class="mt-3">
                @csrf
                <input type="hidden" name="keputusan" value="tidak_lolos">
                <div class="field">
                    <label class="field__label" for="catatan">Catatan (opsional)</label>
                    <textarea class="textarea" id="catatan" name="catatan" maxlength="300"
                              placeholder="Contoh: skor belum memenuhi ambang."></textarea>
                </div>
                <button type="submit" class="btn btn--danger-soft btn--block btn--sm">Nyatakan TIDAK LOLOS</button>
            </form>

            @if ($p->status !== 'menunggu')
                <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="keputusan" value="menunggu">
                    <button type="submit" class="btn btn--ghost btn--block btn--sm">Batalkan keputusan</button>
                </form>
            @endif
        </div>

        <div class="card mt-4">
            <h2 class="card__title" style="font-size:var(--fs-sm);">Status akses tes</h2>
            <div class="row" style="gap:var(--s2);margin-top:var(--s2);">
                <span class="badge badge--{{ $asesmen->tone_jadwal }}">{{ $asesmen->label_jadwal }}</span>
            </div>
            @if ($asesmen->mulai_at || $asesmen->selesai_at)
                <p class="card__desc mt-2" style="font-size:11.5px;">{{ $asesmen->jadwal_teks }}</p>
            @endif

            <form method="POST" action="{{ route('spmb.bank-soal.buka', $asesmen) }}" class="mt-3">
                @csrf
                <button type="submit" class="btn {{ $asesmen->sedangDibuka() ? 'btn--danger-soft' : 'btn--teal' }} btn--block btn--sm">
                    {{ $asesmen->sedangDibuka() ? 'Tutup akses' : 'Buka akses' }}
                </button>
            </form>
        </div>
    </aside>
</div>

@endsection
