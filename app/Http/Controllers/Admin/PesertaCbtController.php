<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\PesertaCbt;
use Illuminate\Http\Request;

/**
 * Peserta CBT — panitia melihat hasil tes lalu menentukan lolos / tidak.
 *
 * Tanpa alur persetujuan: siapa pun yang mengisi identitas saat sakelar
 * dibuka langsung tercatat di sini, lengkap dengan skornya. Tugas panitia
 * tinggal memutuskan lolos atau tidak lolos.
 */
class PesertaCbtController extends Controller
{
    /** Daftar peserta, dikelompokkan per keputusan. */
    public function index(Request $request)
    {
        $q      = trim((string) $request->get('q'));
        $status = $request->get('status', 'menunggu');

        $peserta = PesertaCbt::query()
            ->status($status)
            ->cari($q)
            ->orderBy('created_at')
            ->paginate(15)
            ->withQueryString();

        $asesmen = Assessment::byKode('cbt');

        return view('admin.spmb.peserta-cbt', [
            'pengajuans' => $peserta,
            'q'          => $q,
            'status'     => $status,
            'asesmen'    => $asesmen,
            'stat'       => [
                'menunggu'    => PesertaCbt::where('status', 'menunggu')->count(),
                'lolos'       => PesertaCbt::where('status', 'lolos')->count(),
                'tidak_lolos' => PesertaCbt::where('status', 'tidak_lolos')->count(),
            ],
        ]);
    }

    /** Rincian satu peserta + hasil tesnya. */
    public function show(PesertaCbt $peserta)
    {
        return view('admin.spmb.peserta-cbt-detail', [
            'p'       => $peserta,
            'asesmen' => Assessment::byKode('cbt'),
        ]);
    }

    /** Tetapkan lolos / tidak lolos / kembalikan ke belum diputuskan. */
    public function putuskan(Request $request, PesertaCbt $peserta)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:lolos,tidak_lolos,menunggu'],
            'catatan'   => ['nullable', 'string', 'max:300'],
        ], [
            'keputusan.required' => 'Pilih keputusan untuk peserta ini.',
        ]);

        switch ($data['keputusan']) {
            case 'lolos':
                $peserta->lolos($data['catatan'] ?? null);
                $pesan = "{$peserta->nama} dinyatakan LOLOS.";
                break;

            case 'tidak_lolos':
                $peserta->tidakLolos($data['catatan'] ?? null);
                $pesan = "{$peserta->nama} dinyatakan TIDAK LOLOS.";
                break;

            default:
                $peserta->tunggu();
                $pesan = "Keputusan untuk {$peserta->nama} dibatalkan.";
        }

        return back()->with('sukses', $pesan);
    }
}
