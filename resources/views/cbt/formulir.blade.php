@extends('layouts.sekolah')

@section('title', 'Tes CBT')

@section('content')

<section class="page-head page-head--dark">
    <div class="container">
        <span class="page-head__label">Computer Based Test</span>
        <h1 class="page-head__title">Isi Identitas, Lalu Mulai Tes</h1>
        <p class="page-head__desc">
            Tes sedang berlangsung. Isi data dirimu dengan benar — setelah ini
            kamu langsung masuk ke halaman soal.
        </p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:760px;">

        @if (session('success'))
            <div class="alert alert--success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert--danger">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert--danger">
                <strong>Ada {{ $errors->count() }} isian yang perlu diperbaiki.</strong>
                <ul style="margin-top:6px;padding-left:16px;list-style:disc;">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="jadwal-box jadwal-box--success" style="margin-bottom:var(--s5);">
            <span class="jadwal-box__icon" aria-hidden="true">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 8v4l3 2" stroke-linecap="round"/>
                    <circle cx="12" cy="12" r="9"/>
                </svg>
            </span>
            <div class="jadwal-box__body">
                <strong class="jadwal-box__title">Tes sedang dibuka</strong>
                <p class="jadwal-box__desc">
                    Kamu bisa langsung mengerjakan setelah mengisi identitas.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('cbt.ajukan') }}">
            @csrf

            <div class="card">
                <div class="section__label">Data peserta</div>
                <h2 class="card__title" style="font-size:var(--fs-xl);">Identitas</h2>

                <div class="grid-2 mt-6">
                    <div class="field">
                        <label class="field__label" for="nama">Nama Lengkap <span class="req">*</span></label>
                        <input class="input" type="text" id="nama" name="nama"
                               value="{{ old('nama') }}" required maxlength="120"
                               placeholder="Sesuai rapor atau ijazah">
                        @error('nama') <div class="field__error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="nisn">NISN <span class="req">*</span></label>
                        <input class="input" type="text" id="nisn" name="nisn"
                               value="{{ old('nisn') }}" required inputmode="numeric"
                               maxlength="10" placeholder="10 digit">
                        <div class="field__hint">Dipakai panitia untuk mencocokkan data dengan sekolah asal.</div>
                        @error('nisn') <div class="field__error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="sekolah_asal">Sekolah Asal <span class="req">*</span></label>
                        <input class="input" type="text" id="sekolah_asal" name="sekolah_asal"
                               value="{{ old('sekolah_asal') }}" required maxlength="150"
                               placeholder="Nama SMP/MTs">
                        @error('sekolah_asal') <div class="field__error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="jurusan">Minat Kompetensi Keahlian</label>
                        <select class="select" id="jurusan" name="jurusan">
                            <option value="">Belum menentukan</option>
                            <option value="tjkt" @selected(old('jurusan') === 'tjkt')>
                                Teknik Jaringan Komputer &amp; Telekomunikasi
                            </option>
                            <option value="manajemen" @selected(old('jurusan') === 'manajemen')>
                                Manajemen Perkantoran &amp; Layanan Bisnis
                            </option>
                        </select>
                        @error('jurusan') <div class="field__error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="telepon">Nomor WhatsApp <span class="req">*</span></label>
                        <input class="input" type="tel" id="telepon" name="telepon"
                               value="{{ old('telepon') }}" required maxlength="20"
                               inputmode="tel" placeholder="0812 xxxx xxxx">
                        <div class="field__hint">Dipakai panitia untuk mengabarkan hasil tes.</div>
                        @error('telepon') <div class="field__error">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="field__label" for="email">Email <span class="text-muted">(opsional)</span></label>
                        <input class="input" type="email" id="email" name="email"
                               value="{{ old('email') }}" maxlength="120"
                               placeholder="nama@email.com">
                        @error('email') <div class="field__error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="alert alert--info mt-4">
                    <strong>Perhatian.</strong>
                    Pastikan nama dan NISN benar — data ini yang dipakai panitia
                    untuk menentukan hasil tes. Setelah tombol mulai ditekan,
                    kamu langsung masuk ke soal dan waktu pengerjaan berjalan.
                </div>
            </div>

            <div class="row-wrap mt-4">
                <button type="submit" class="btn btn--teal">Mulai mengerjakan &rarr;</button>
                <a href="{{ route('cbt.status') }}" class="btn btn--outline-soft">Cek hasil tes</a>
            </div>
        </form>

    </div>
</section>

@endsection
