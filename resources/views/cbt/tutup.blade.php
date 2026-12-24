@extends('layouts.sekolah')

@section('title', 'CBT Sedang Ditutup')

@section('content')

<section class="page-head page-head--dark">
    <div class="container">
        <span class="page-head__label">Computer Based Test</span>
        <h1 class="page-head__title">CBT Sedang Ditutup</h1>
        <p class="page-head__desc">
            Akses tes berbasis komputer sedang tidak dibuka oleh panitia.
        </p>
    </div>
</section>

<section class="section">
    <div class="container container--narrow">

        <div class="card tutup-card">
            <span class="tutup-card__icon" aria-hidden="true">
                <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/>
                </svg>
            </span>

            <h2 class="tutup-card__title">CBT sedang ditutup</h2>

            <p class="tutup-card__desc">
                Halaman tes hanya bisa diakses saat panitia membuka aksesnya.
                Silakan kembali lagi pada jam tes yang dijadwalkan.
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
                <a href="{{ route('home') }}" class="btn btn--outline-soft">Kembali ke beranda</a>
            </div>
        </div>

    </div>
</section>

@endsection
