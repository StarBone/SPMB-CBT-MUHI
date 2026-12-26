@extends('layouts.admin')

@section('title', 'Tambah Asesmen')
@section('page_title', 'Tambah Asesmen Baru')
@section('page_subtitle', 'Buat paket asesmen baru untuk peserta SPMB')

@section('content')

@if ($errors->any())
    <div class="alert alert--danger">
        <ul style="margin:0;padding-left:16px;list-style:disc;">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('spmb.bank-soal.store-asesmen') }}">
    @csrf

    <div class="card">
        <div class="field">
            <label class="field__label" for="nama">Nama Asesmen <span class="req">*</span></label>
            <input class="input" type="text" id="nama" name="nama" required maxlength="120"
                   placeholder="Contoh: Tes Potensi Akademik"
                   value="{{ old('nama') }}">
            @error('nama') <div class="field__error">{{ $message }}</div> @enderror
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="field">
                <label class="field__label" for="kode">Kode Asesmen</label>
                <input class="input" type="text" id="kode" name="kode" maxlength="30"
                       placeholder="Contoh: akademik (kosongkan = otomatis)"
                       value="{{ old('kode') }}">
                <small style="color:#777;">
                    Dipakai untuk alamat URL peserta. Kosongkan agar dibuat otomatis dari nama.
                </small>
                @error('kode') <div class="field__error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="field__label" for="jenis">Jenis Soal <span class="req">*</span></label>
                <select class="input" id="jenis" name="jenis" required>
                    <option value="cbt" @selected(old('jenis', 'cbt') === 'cbt')>CBT (Pilihan Ganda)</option>
                    <option value="skala" @selected(old('jenis') === 'skala')>Minat Bakat (Skala 1–5)</option>
                </select>
                @error('jenis') <div class="field__error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label class="field__label" for="deskripsi">Deskripsi</label>
            <textarea class="input" id="deskripsi" name="deskripsi" rows="2" maxlength="500"
                      placeholder="Keterangan singkat untuk peserta (opsional)">{{ old('deskripsi') }}</textarea>
            @error('deskripsi') <div class="field__error">{{ $message }}</div> @enderror
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="field">
                <label class="field__label" for="jumlah_tampil">Jumlah Soal Ditampilkan <span class="req">*</span></label>
                <input class="input" type="number" id="jumlah_tampil" name="jumlah_tampil"
                       min="0" max="500" required
                       value="{{ old('jumlah_tampil', 0) }}">
                <small style="color:#777;">
                    Isi <strong>0</strong> untuk menampilkan semua soal aktif.
                </small>
                @error('jumlah_tampil') <div class="field__error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="field__label" for="durasi_menit">Durasi (menit) <span class="req">*</span></label>
                <input class="input" type="number" id="durasi_menit" name="durasi_menit"
                       min="1" max="600" required
                       value="{{ old('durasi_menit', 30) }}">
                @error('durasi_menit') <div class="field__error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label class="field__label">Pengacakan</label>
            <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                <input type="checkbox" name="acak_soal" value="1"
                       @if (old('acak_soal', true)) checked @endif>
                <span>Acak urutan soal per peserta</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="acak_opsi" value="1"
                       @if (old('acak_opsi', true)) checked @endif>
                <span>Acak urutan pilihan jawaban</span>
            </label>
        </div>

        <div class="field">
            <label class="field__label">Jadwal Akses Tes</label>
            <label class="switch-row" style="display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;">
                <input type="checkbox" name="dibuka" value="1"
                       @if (old('dibuka', true)) checked @endif>
                <span>
                    <strong style="display:block;font-size:13px;">Buka akses tes sekarang</strong>
                    <small style="color:#777;">
                        Bila dimatikan, peserta belum bisa mengerjakan asesmen ini sampai dibuka.
                    </small>
                </span>
            </label>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="field" style="margin-bottom:0;">
                    <label class="field__label" for="mulai_at">Buka otomatis</label>
                    <input class="input" type="datetime-local" id="mulai_at" name="mulai_at"
                           value="{{ old('mulai_at') }}">
                    <small style="color:#777;">Kosongkan bila ingin membuka manual.</small>
                    @error('mulai_at') <div class="field__error">{{ $message }}</div> @enderror
                </div>

                <div class="field" style="margin-bottom:0;">
                    <label class="field__label" for="selesai_at">Tutup otomatis</label>
                    <input class="input" type="datetime-local" id="selesai_at" name="selesai_at"
                           value="{{ old('selesai_at') }}">
                    <small style="color:#777;">Setelah jam ini, akses tertutup sendiri.</small>
                    @error('selesai_at') <div class="field__error">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="field" style="margin-bottom:0;">
            <label class="field__label">Paket Seleksi</label>
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="aktif" value="1"
                       @if (old('aktif', true)) checked @endif>
                <span>Aktifkan dalam daftar asesmen peserta</span>
            </label>
        </div>
    </div>

    <div style="display:flex;gap:10px;margin-top:16px;">
        <button class="btn btn--teal" type="submit">Simpan &amp; Tambah Soal</button>
        <a class="btn btn--ghost" href="{{ route('spmb.bank-soal.index') }}">Batal</a>
    </div>
</form>

@endsection
