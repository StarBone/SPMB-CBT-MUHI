@extends('layouts.sekolah')

@section('title', 'Hasil Tes CBT')

@section('content')

<section class="page-head page-head--dark">
    <div class="container">
        <span class="page-head__label">Hasil tes</span>
        <h1 class="page-head__title">Pengumuman Tes CBT</h1>
        <p class="page-head__desc">
            Masukkan NISN untuk melihat keputusan panitia atas hasil tesmu.
        </p>
    </div>
</section>

<section class="section">
    <div class="container container--narrow">

        @if (session('success'))
            <div class="alert alert--success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert--danger">{{ $errors->first() }}</div>
        @endif

        @if (! $p)
            <div class="card">
                <h2 class="card__title">Data tes tidak ditemukan</h2>
                <p class="card__desc mt-2">
                    @if ($nisn)
                        Belum ada peserta tes dengan NISN <strong>{{ $nisn }}</strong>.
                        Pastikan angkanya benar, atau ikuti tes saat aksesnya dibuka.
                    @else
                        Isi NISN yang kamu pakai saat mengerjakan tes.
                    @endif
                </p>

                <form method="POST" action="{{ route('cbt.cek-status') }}" class="mt-4">
                    @csrf
                    <div class="field">
                        <label class="field__label" for="nisn">NISN</label>
                        <div class="row" style="gap:var(--s2);">
                            <input class="input" type="text" id="nisn" name="nisn"
                                   required inputmode="numeric" maxlength="10"
                                   value="{{ $nisn }}" placeholder="10 digit">
                            <button type="submit" class="btn btn--primary btn--sm">Cek</button>
                        </div>
                    </div>
                </form>

                <div class="row-wrap mt-4">
                    <a href="{{ route('cbt.masuk') }}" class="btn btn--outline-soft btn--sm">Halaman CBT</a>
                </div>
            </div>

        @else
            <div class="card">
                <div class="card-head">
                    <h2 class="card__title">{{ $p->nama }}</h2>
                    <span class="badge badge--{{ $p->status_tone }}">{{ $p->status_label }}</span>
                </div>

                <div class="ident-grid mt-4">
                    <div>
                        <span class="ident__k">NISN</span>
                        <span class="ident__v">{{ $p->nisn }}</span>
                    </div>
                    <div>
                        <span class="ident__k">Sekolah asal</span>
                        <span class="ident__v">{{ $p->sekolah_asal }}</span>
                    </div>
                    <div>
                        <span class="ident__k">Jurusan pilihan</span>
                        <span class="ident__v">{{ $p->jurusan_label }}</span>
                    </div>
                    <div>
                        <span class="ident__k">Mengikuti tes</span>
                        <span class="ident__v">{{ $p->created_at?->format('d/m/Y H.i') }}</span>
                    </div>
                </div>

                @if ($p->status === 'lolos')
                    <div class="alert alert--success mt-4">
                        <strong>Selamat — kamu dinyatakan LOLOS.</strong>
                        Panitia sudah menetapkan hasil tesmu
                        @if ($p->diputuskan_at)
                            pada {{ $p->diputuskan_at->format('d/m/Y') }}
                        @endif
                        . Informasi selanjutnya akan disampaikan panitia SPMB.
                    </div>
                @elseif ($p->status === 'tidak_lolos')
                    <div class="alert alert--danger mt-4">
                        <strong>Maaf, kamu dinyatakan belum lolos.</strong>
                        {{ $p->catatan ?: 'Panitia sudah menetapkan hasil tesmu.' }}
                    </div>
                @else
                    <div class="menunggu-box mt-4">
                        <span class="menunggu-box__icon" aria-hidden="true">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <div>
                            <strong>Menunggu keputusan panitia</strong>
                            <p>
                                Hasil tesmu sudah masuk. Panitia akan menetapkan
                                lolos atau tidaknya; cek lagi halaman ini nanti.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <p class="text-center mt-6">
                <a href="{{ route('cbt.masuk') }}" class="text-xs text-muted">&larr; Kembali ke halaman CBT</a>
            </p>
        @endif

    </div>
</section>

@endsection
