<?php

namespace App\Support;

/**
 * Data konten sekolah terpusat.
 * Ubah di sini → otomatis tampil di seluruh halaman.
 */
class Sekolah
{
    public const NAMA      = 'SMK Muhammadiyah 01 Kota Bekasi';
    public const NAMA_PENDEK = 'SMK MUHI 01 Bekasi';
    public const TAGLINE   = 'Sekolah menjunjung tinggi nilai agamis dalam penerapan pembelajaran sesuai dengan visi misi Muhammadiyah.';
    public const TENTANG   = 'SMK Muhammadiyah 01 Bekasi adalah sekolah menengah kejuruan yang mengedepankan pendidikan agamis sebagai dasar pendidikan.';

    /**
     * Tahun ajaran SPMB — DIHITUNG dari kalender, bukan ditulis tetap.
     *
     * Desember 2026 sampai November 2027 menghasilkan "2027/2028";
     * Desember 2027 mulai menghasilkan "2028/2029" secara otomatis.
     * Lihat App\Support\PeriodeSpmb.
     *
     * Method ini menggantikan konstanta TAHUN_AJARAN yang lama. Semua view
     * dan controller memanggil Sekolah::tahunAjaran() supaya tampilan
     * "SPMB 2027" berpindah sendiri tiap Desember.
     */
    public static function tahunAjaran(): string
    {
        return PeriodeSpmb::tahunAjaran();
    }

    /** Label siap pakai: "SPMB 2027". */
    public static function labelSpmb(): string
    {
        return PeriodeSpmb::label();
    }

    /** Navigasi utama */
    public static function nav(): array
    {
        return [
            ['label' => 'Beranda',  'route' => 'home'],
            ['label' => 'Sejarah',  'route' => 'sejarah'],
            ['label' => 'Guru',     'route' => 'guru'],
            ['label' => 'Artikel',  'route' => 'artikel.index'],
            ['label' => 'Pengumuman', 'route' => 'sekolah.pengumuman'],
            ['label' => 'SPMB',     'route' => 'spmb'],
            ['label' => 'BKK',      'route' => 'bkk'],
            ['label' => 'Informasi','route' => 'informasi'],
        ];
    }

    /**
     * Tautan CBT.
     *
     * Dulu menunjuk ke situs CBT eksternal (cbt.smkmuhammadiyah01bekasi...).
     * Sekarang semua tombol CBT menuju /cbt — halaman yang memeriksa jadwal
     * lebih dulu, sehingga panitia bisa mengunci seluruh tombol sekaligus
     * lewat satu sakelar.
     */
    public static function cbt(): string
    {
        return route('cbt.masuk');
    }

    /** Media sosial resmi */
    public static function socials(): array
    {
        return [
            ['name' => 'Instagram', 'url' => 'https://www.instagram.com/smkmuhammadiyah01bks/', 'icon' => 'instagram'],
            ['name' => 'Facebook',  'url' => 'https://www.facebook.com/p/SMK-Muhammadiyah-1-Bekasi-100049092296179/', 'icon' => 'facebook'],
            ['name' => 'YouTube',   'url' => 'https://www.youtube.com/', 'icon' => 'youtube'],
            ['name' => 'TikTok',    'url' => 'https://www.tiktok.com/@smk_muhi01_bekasi', 'icon' => 'tiktok'],
        ];
    }

    /** Call center / narahubung */
    public static function contacts(): array
    {
        return [
            ['name' => 'Bu Siti',        'phone' => '081808478445', 'label' => '0818 0847 8445'],
            ['name' => 'Dina',      'phone' => '085890808179',  'label' => '0858 9080 8179'],
            ['name' => 'Adm Keuangan',      'phone' => '085129447753',  'label' => '0851 2944 7753'],
        ];
    }

    /**
     * Visi & Misi — sesuai Surat Perubahan Visi dan Misi
     * Nomor 266/III.4.AU/F/VII/2026, berlaku Tahun Pelajaran 2026–2027.
     *
     * Visi dan misi baru ini menggantikan rumusan sebelumnya:
     *   Visi lama: "Menghasilkan Lulusan yang berakarakter Islami dan Berkualitas"
     */
    public static function visi(): string
    {
        return 'Menghasilkan Lulusan SMK yang berakhlak Islami dan Berkualitas serta siap bersaing di Era Globalisasi.';
    }

    public static function misi(): array
    {
        return [
            'Menanamkan nilai-nilai Keislaman dan Kemuhammadiyahan.',
            'Meningkatkan kemampuan Ilmu Pengetahuan dan Teknologi.',
            'Mampu beradaptasi dan bersaing di Era Globalisasi yang dinamis.',
            'Menghasilkan lulusan yang siap Bekerja, Melanjutkan dan Wirausaha.',
        ];
    }

    /** Sejarah singkat */
    public static function sejarah(): array
    {
        return [
            'paragraf' => [
                'SMK Muhammadiyah I Kota Bekasi dirintis sejak 1999 oleh Majelis Pendidikan Dasar dan Menengah Pimpinan Daerah Muhammadiyah Kota Bekasi periode 1995–2000, dipimpin oleh Drs. H. Dardiri Dahlan, MM selaku Ketua Majelis Dikdasmen PDM Kota Bekasi, yang didampingi oleh Moch. Arifin Kadafi, ST selaku Sekretaris Majelis Dikdasmen PDM Kota Bekasi.',
                'Sejak awal berdiri, sekolah ini berkomitmen menjadikan pendidikan agamis sebagai fondasi, sejalan dengan visi dan misi Muhammadiyah dalam mencerdaskan kehidupan bangsa.',
                'Hingga kini SMK Muhammadiyah 01 Kota Bekasi terus berkembang, membuka dua kompetensi keahlian — Teknik Jaringan Komputer dan Telekomunikasi (TJKT) serta Manajemen Perkantoran dan Layanan Bisnis (MPLB) — dengan dukungan tenaga pendidik berpengalaman.',
            ],
            'tonggak' => [
                ['1999', 'Dirintis', 'Dimulai oleh Majelis Dikdasmen PDM Kota Bekasi.'],
                ['2000-an', 'Berkembang', 'Penambahan rombongan belajar dan sarana pembelajaran.'],
                ['Kini', 'Dua jurusan', 'TJKT dan MPLB dengan kemitraan dunia industri.'],
                ['2026', 'Penyempurnaan visi & misi', 'Berlaku mulai tahun pelajaran 2026–2027 sesuai surat perubahan visi dan misi.'],
            ],
        ];
    }

    /** Testimoni alumni */
    public static function testimonials(): array
    {
        return [
            [
                'name'  => 'Annas',
                'role'  => 'TNI – AU',
                'quote' => 'SMK MUHI mengajarkan disiplin hingga saya lolos TNI AU.',
            ],
            [
                'name'  => 'Dina',
                'role'  => 'Public Speaker',
                'quote' => 'SMK membuat saya membangun jati diri sehingga bisa sampai sekarang.',
            ],
            [
                'name'  => 'Siti Hidayatur',
                'role'  => 'Guru',
                'quote' => 'SMK MUHI membangun karakter dalam keseharian.',
            ],
        ];
    }

}
