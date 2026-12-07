<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\TanganiGalatDb;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StokController extends Controller
{
    use TanganiGalatDb;

    /** Kategori penggunaan bahan (sama dengan ENUM di database, lihat perubahan/006). */
    private const KATEGORI = ['PERSIAPAN', 'CUTTING', 'JAHIT', 'BORDIR', 'SABLON', 'FINISHING', 'QC', 'PACKING', 'UMUM'];

    /** Daftar stok bahan + ringkasan untuk kartu metrik. */
    public function index()
    {
        // lokasi & penting (prioritas pembelian) ada di tabel bahan_baku, bukan di view.
        $bahan = DB::table('v_stok_bahan as v')
            ->join('bahan_baku as b', 'b.id', '=', 'v.id')
            ->orderBy('v.nama')
            ->get(['v.*', 'b.lokasi', 'b.penting']);

        // Kategori/tahap tempat tiap bahan boleh dipakai (tabel bahan_kategori).
        $peta = DB::table('bahan_kategori')->get()->groupBy('bahan_id')
            ->map(fn ($r) => $r->pluck('kategori')->values());
        $bahan = $bahan->map(function ($b) use ($peta) {
            $b->kategori = $peta->get($b->id, collect())->values();

            return $b;
        });

        return response()->json([
            'message' => 'Data stok berhasil diambil',
            'ringkasan' => [
                'total' => $bahan->count(),
                'habis' => $bahan->filter(fn ($b) => (float) $b->stok_tersedia <= 0)->count(),
                'menipis' => $bahan->filter(fn ($b) => (float) $b->stok_tersedia > 0 && (int) $b->menipis === 1)->count(),
                'aman' => $bahan->filter(fn ($b) => (int) $b->menipis === 0)->count(),
            ],
            'data' => $bahan,
        ]);
    }

    /** Hanya bahan yang menipis/habis (untuk peringatan di dashboard). */
    public function peringatan()
    {
        $data = DB::table('v_stok_bahan')
            ->where('menipis', 1)
            ->orderBy('stok_tersedia')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'name' => trim($b->nama . ' ' . $b->warna),
                'qty' => (float) $b->stok_tersedia,
                'min' => (float) $b->stok_minimum,
                'unit' => $b->satuan,
                'status' => (float) $b->stok_tersedia <= 0 ? 'Habis' : 'Menipis',
            ]);

        return response()->json(['message' => 'Peringatan stok berhasil diambil', 'data' => $data]);
    }

    /** Riwayat pemakaian, penerimaan, dan opname. */
    public function riwayat(Request $request)
    {
        $data = DB::table('transaksi_bahan as t')
            ->join('bahan_baku as b', 'b.id', '=', 't.bahan_id')
            ->leftJoin('work_order as w', 'w.id', '=', 't.work_order_id')
            ->leftJoin('pengguna as p', 'p.id', '=', 't.dicatat_oleh')
            ->orderByDesc('t.id')
            ->limit((int) $request->query('limit', 50))
            ->get([
                't.id', 't.tanggal', 't.jenis', 't.jumlah', 't.keterangan', 't.kategori_penggunaan',
                'b.nama as bahan', 'b.satuan', 'w.nomor_wo', 'p.nama as dicatat_oleh_nama',
            ]);

        return response()->json(['message' => 'Riwayat stok berhasil diambil', 'data' => $data]);
    }

    /**
     * Catat pemakaian bahan untuk sebuah Work Order.
     * Disimpan sebagai jumlah NEGATIF. Trigger transaksi_sebelum_insert yang
     * menolak jika stok jadi minus.
     */
    public function pemakaian(Request $request)
    {
        $v = $request->validate([
            'work_order_id' => ['required', 'integer', 'exists:work_order,id'],
            'bahan_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'kategori_penggunaan' => ['required', Rule::in(self::KATEGORI)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $wo = DB::table('work_order')->where('id', $v['work_order_id'])->first();
        if ($wo->status_wo !== 'DITERUSKAN') {
            return response()->json(['message' => 'Work Order belum diteruskan ke Produksi.'], 422);
        }

        try {
            $id = DB::table('transaksi_bahan')->insertGetId([
                'bahan_id' => $v['bahan_id'],
                'jenis' => 'PEMAKAIAN_WO',
                'jumlah' => -1 * (float) $v['jumlah'],
                'work_order_id' => $v['work_order_id'],
                'keterangan' => $v['keterangan'] ?? null,
                'kategori_penggunaan' => $v['kategori_penggunaan'],
                'dicatat_oleh' => Auth::id(),
            ]);
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Pemakaian bahan berhasil dicatat',
            'data' => ['id' => $id, 'stok' => DB::table('v_stok_bahan')->where('id', $v['bahan_id'])->first()],
        ], 201);
    }

    /**
     * Stok opname: isi stok fisik, selisih dihitung trigger lalu otomatis
     * dibuat transaksi OPNAME. Keterangan wajib (alasan penyesuaian).
     */
    public function opname(Request $request)
    {
        $v = $request->validate([
            'bahan_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'stok_fisik' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        try {
            $id = DB::table('stok_opname')->insertGetId($v + ['dicatat_oleh' => Auth::id()]);
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Stok opname berhasil dicatat',
            'data' => [
                'opname' => DB::table('stok_opname')->find($id),
                'stok' => DB::table('v_stok_bahan')->where('id', $v['bahan_id'])->first(),
            ],
        ], 201);
    }
}
