@extends('layouts.admin')

@section('title', 'Bank Soal')
@section('page_title', 'Bank Soal')
@section('page_subtitle', 'Kelola soal CBT, Pengetahuan Umum, dan Minat Bakat')

@section('content')

<div class="alert alert--info" style="margin-bottom:16px;">
    <strong>Perubahan aman untuk peserta.</strong>
    Peserta yang <em>sedang</em> mengerjakan ujian tidak terpengaruh, karena soal mereka
    sudah dikunci saat ujian dimulai. Perubahan hanya berlaku untuk peserta berikutnya.
</div>

{{-- Pintasan ke persetujuan peserta + sakelar jadwal --}}
<div class="row-wrap" style="margin-bottom:16px;">
    <a class="btn btn--teal btn--sm" href="{{ route('spmb.peserta-cbt.index') }}">
        Peserta CBT
        @php $nMenunggu = \App\Models\PesertaCbt::where('status', 'menunggu')->count(); @endphp
        @if ($nMenunggu)
            <span class="badge badge--warning">{{ $nMenunggu }}</span>
        @endif
    </a>
    <span class="text-sm text-muted">
        Peserta mengisi identitas saat CBT dibuka; panitia menentukan lolos atau tidak.
    </span>
</div>

<div class="card">
    <div class="card__head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:1rem;">
        <h2 class="card__title">Daftar Asesmen</h2>
        <a class="btn btn--primary btn--sm" href="{{ route('spmb.bank-soal.create-asesmen') }}">
            + Tambah Asesmen
        </a>
    </div>

    <div style="overflow-x:auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>Asesmen</th>
                    <th>Jenis</th>
                    <th style="text-align:center;">Soal Aktif</th>
                    <th style="text-align:center;">Ditampilkan</th>
                    <th style="text-align:center;">Durasi</th>
                    <th style="text-align:center;">Akses Tes</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($asesmens as $a)
                    <tr>
                        <td><strong>{{ $a->nama }}</strong></td>
                        <td>
                            <span class="badge badge--muted">{{ $a->labelJenis() }}</span>
                        </td>
                        <td style="text-align:center;">
                            <strong>{{ $a->jumlah_soal_aktif }}</strong>
                            @if ($a->jumlah_soal_total > $a->jumlah_soal_aktif)
                                <br><small style="color:#8a6d3b;">
                                    {{ $a->jumlah_soal_total - $a->jumlah_soal_aktif }} nonaktif
                                </small>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            {{ $a->jumlah_tampil > 0 ? $a->jumlah_tampil : 'semua' }}
                        </td>
                        <td style="text-align:center;">{{ $a->durasi_menit }} m</td>
                        <td style="text-align:center;">
                            <span class="badge badge--{{ $a->tone_jadwal }}">{{ $a->label_jadwal }}</span>
                            @if ($a->mulai_at || $a->selesai_at)
                                <br><small style="color:#777;">{{ $a->jadwal_teks }}</small>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            {{-- Sakelar utama: satu klik buka/tutup di hari tes --}}
                            <form method="POST" style="display:inline;"
                                  action="{{ route('spmb.bank-soal.buka', $a) }}">
                                @csrf
                                <button class="btn btn--sm {{ $a->sedangDibuka() ? 'btn--danger-soft' : 'btn--primary' }}"
                                        type="submit">
                                    {{ $a->sedangDibuka() ? 'Tutup' : 'Buka' }}
                                </button>
                            </form>

                            <a class="btn btn--sm btn--primary"
                               href="{{ route('spmb.bank-soal.soal', $a) }}">Lihat Soal</a>
                            <a class="btn btn--sm btn--ghost"
                               href="{{ route('spmb.bank-soal.edit', $a) }}">Atur</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:#777;padding:24px;">
                            Belum ada asesmen. Jalankan seeder untuk memuat bank soal awal.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
