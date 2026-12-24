@extends('layouts.admin')

@section('title', 'Peserta CBT')
@section('page_title', 'Peserta CBT')
@section('page_subtitle', 'Data peserta tes dan penentuan lolos / tidak lolos')

@section('content')

{{-- ============ SAKELAR JADWAL ============ --}}
<div class="card jadwal-admin jadwal-admin--{{ $asesmen->tone_jadwal }}">
    <div class="jadwal-admin__body">
        <span class="jadwal-admin__label">Akses {{ $asesmen->nama }}</span>
        <div class="row" style="gap:var(--s3);flex-wrap:wrap;">
            <span class="badge badge--{{ $asesmen->tone_jadwal }}">{{ $asesmen->label_jadwal }}</span>
            @if ($asesmen->mulai_at || $asesmen->selesai_at)
                <span class="jadwal-admin__jadwal">{{ $asesmen->jadwal_teks }}</span>
            @endif
        </div>
        <p class="jadwal-admin__desc">
            @if ($asesmen->sedangDibuka())
                CBT sedang berlangsung — peserta bisa mengisi identitas dan langsung
                mengerjakan. Matikan sakelar begitu tes selesai.
            @else
                CBT sedang ditutup. Halaman /cbt hanya menampilkan "CBT sedang ditutup"
                sampai sakelar dinyalakan lagi.
            @endif
        </p>
    </div>

    <form method="POST" action="{{ route('spmb.bank-soal.buka', $asesmen) }}" class="jadwal-admin__action">
        @csrf
        <button type="submit" class="btn {{ $asesmen->sedangDibuka() ? 'btn--danger-soft' : 'btn--teal' }} btn--block">
            {{ $asesmen->sedangDibuka() ? 'Tutup akses tes' : 'Buka akses tes' }}
        </button>
    </form>
</div>

{{-- ============ RINGKASAN ============ --}}
<div class="stat-grid">
    <a href="{{ route('spmb.peserta-cbt.index', ['status' => 'menunggu']) }}" class="stat stat--link">
        <span class="stat__label">Belum diputuskan</span>
        <span class="stat__value" style="color:var(--warning);">{{ $stat['menunggu'] }}</span>
        <span class="stat__sub">perlu ditetapkan</span>
    </a>
    <a href="{{ route('spmb.peserta-cbt.index', ['status' => 'lolos']) }}" class="stat stat--link">
        <span class="stat__label">Lolos</span>
        <span class="stat__value" style="color:var(--success);">{{ $stat['lolos'] }}</span>
        <span class="stat__sub">dinyatakan lolos</span>
    </a>
    <a href="{{ route('spmb.peserta-cbt.index', ['status' => 'tidak_lolos']) }}" class="stat stat--link">
        <span class="stat__label">Tidak lolos</span>
        <span class="stat__value" style="color:var(--danger);">{{ $stat['tidak_lolos'] }}</span>
        <span class="stat__sub">dinyatakan tidak lolos</span>
    </a>
</div>

<form method="GET" action="{{ route('spmb.peserta-cbt.index') }}" class="adm-bar">
    <div class="adm-bar__filters">
        <input class="input" type="search" name="q" value="{{ $q }}"
               placeholder="Cari nama, NISN, atau sekolah…" style="min-width:240px;">
        <select class="select" name="status" style="min-width:160px;">
            @foreach (\App\Models\PesertaCbt::STATUS as $val => $label)
                <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn--primary btn--sm">Cari</button>
        @if ($q !== '')
            <a href="{{ route('spmb.peserta-cbt.index', ['status' => $status]) }}" class="btn btn--ghost btn--sm">Reset</a>
        @endif
    </div>
</form>

@if ($pengajuans->isEmpty())
    <div class="card" style="text-align:center;padding:var(--s10);">
        <h2 class="card__title">
            {{ $status === 'menunggu' ? 'Belum ada peserta yang perlu diputuskan' : 'Belum ada data di sini' }}
        </h2>
        <p class="card__desc mt-2">
            @if ($status === 'menunggu')
                Peserta yang mengisi identitas saat CBT dibuka akan muncul di sini
                beserta skornya.
            @else
                Belum ada peserta dengan status ini.
            @endif
        </p>
        <a href="{{ route('spmb.bank-soal.index') }}" class="btn btn--ghost mt-6">Kembali ke bank soal</a>
    </div>
@else
    <p class="text-sm text-muted" style="margin-bottom:var(--s4);">
        {{ $pengajuans->total() }} peserta, diurutkan dari yang paling lama.
    </p>

    <div class="verif-list">
        @foreach ($pengajuans as $p)
            @php $att = $p->attemptCbt(); @endphp
            <article class="verif-item">
                <div class="verif-item__body">
                    <div class="verif-item__top">
                        <code class="adm-nomor">{{ $p->nisn }}</code>
                        <span class="badge badge--{{ $p->status_tone }}">{{ $p->status_label }}</span>
                        @if ($att && in_array($att->status, ['selesai', 'habis']))
                            <span class="badge badge--muted">Skor {{ $att->skor ?? 0 }}</span>
                        @elseif ($att)
                            <span class="badge badge--warning">Sedang mengerjakan</span>
                        @endif
                    </div>

                    <h3 class="verif-item__name">{{ $p->nama }}</h3>

                    <dl class="verif-item__meta">
                        <div><dt>Sekolah asal</dt><dd>{{ $p->sekolah_asal }}</dd></div>
                        <div><dt>Jurusan</dt><dd>{{ $p->jurusan_label }}</dd></div>
                        <div><dt>WhatsApp</dt><dd>{{ $p->telepon ?: '—' }}</dd></div>
                        <div><dt>Mengisi</dt><dd>{{ $p->created_at?->format('d/m/Y H.i') }}</dd></div>
                    </dl>

                    @if ($p->catatan)
                        <p class="text-xs" style="color:var(--danger);margin-top:var(--s2);">
                            Catatan: {{ $p->catatan }}
                        </p>
                    @endif
                </div>

                <div class="verif-item__actions">
                    <a href="{{ route('spmb.peserta-cbt.show', $p) }}" class="btn btn--ghost btn--sm">Periksa</a>

                    @if ($p->status !== 'lolos')
                        <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}">
                            @csrf
                            <input type="hidden" name="keputusan" value="lolos">
                            <button type="submit" class="btn btn--primary btn--sm">Lolos</button>
                        </form>
                    @endif

                    @if ($p->status !== 'tidak_lolos')
                        <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}">
                            @csrf
                            <input type="hidden" name="keputusan" value="tidak_lolos">
                            <button type="submit" class="btn btn--danger-soft btn--sm">Tidak lolos</button>
                        </form>
                    @endif

                    @if ($p->status !== 'menunggu')
                        <form method="POST" action="{{ route('spmb.peserta-cbt.putuskan', $p) }}">
                            @csrf
                            <input type="hidden" name="keputusan" value="menunggu">
                            <button type="submit" class="btn btn--ghost btn--sm">Batalkan</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    <div class="adm-pager">
        <span class="text-sm text-muted">
            Menampilkan {{ $pengajuans->firstItem() }}–{{ $pengajuans->lastItem() }}
            dari {{ $pengajuans->total() }}
        </span>
        <div class="adm-pager__links">
            @if ($pengajuans->onFirstPage())
                <span class="btn btn--ghost btn--sm">Sebelumnya</span>
            @else
                <a href="{{ $pengajuans->previousPageUrl() }}" class="btn btn--ghost btn--sm">Sebelumnya</a>
            @endif
            @if ($pengajuans->hasMorePages())
                <a href="{{ $pengajuans->nextPageUrl() }}" class="btn btn--primary btn--sm">Berikutnya</a>
            @else
                <span class="btn btn--ghost btn--sm">Berikutnya</span>
            @endif
        </div>
    </div>
@endif

@endsection
