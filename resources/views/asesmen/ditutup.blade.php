@extends('layouts.sekolah')

@section('title', 'Akses ditutup')

@section('content')

<section class="section">
    <div class="container container--narrow">

        <div class="card tutup-card">
            <span class="tutup-card__icon" aria-hidden="true">
                <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/>
                </svg>
            </span>

            <h1 class="tutup-card__title">CBT sedang ditutup</h1>

            <p class="tutup-card__desc">
                Halaman tes hanya dapat diakses selama panitia membuka aksesnya.
                {{ \App\Http\Controllers\CbtController::pesanJadwal($a) }}
            </p>

            @if ($a->mulai_at || $a->selesai_at)
                <div class="jadwal-box jadwal-box--{{ $a->tone_jadwal }}" style="text-align:left;margin-top:var(--s5);">
                    <span class="jadwal-box__icon" aria-hidden="true">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <div class="jadwal-box__body">
                        <strong class="jadwal-box__title">Jadwal tes</strong>
                        <span class="jadwal-box__jadwal">{{ $a->jadwal_teks }}</span>
                    </div>
                </div>
            @endif

            <div class="row-wrap mt-6" style="justify-content:center;">
                <a href="{{ route('cbt.masuk') }}" class="btn btn--teal">Halaman CBT</a>
                <a href="{{ route('dashboard') }}" class="btn btn--outline-soft">Kembali ke dashboard</a>
            </div>

            <p class="text-xs text-muted mt-5">
                Panitia akan membuka akses pada jam tes. Coba muat ulang halaman ini
                setelah waktu yang tertera.
            </p>
        </div>

    </div>
</section>

@endsection
