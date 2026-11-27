<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\TanganiGalatDb;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Alur status (dijaga trigger): DIAJUKAN > DISETUJUI > DITERIMA (atau DITOLAK).
 *  - PRODUKSI : mengajukan dan mencatat penerimaan barang
 *  - OWNER    : menyetujui / menolak (route-nya nanti di grup Owner)
 * Stok bertambah otomatis oleh trigger saat status menjadi DITERIMA.
 */
class PembelianController extends Controller
{
    use TanganiGalatDb;

    public function index()
    {
        $pembelian = DB::table('v_pembelian')->orderByDesc('id')->get();

        $item = DB::table('pembelian_item as i')
            ->join('bahan_baku as b', 'b.id', '=', 'i.bahan_id')
            ->whereIn('i.pembelian_id', $pembelian->pluck('id'))
            ->get(['i.*', 'b.nama as bahan', 'b.satuan'])
            ->groupBy('pembelian_id');

        $data = $pembelian->map(function ($p) use ($item) {
            $p->item = $item->get($p->id, collect())->values();

            return $p;
        });

        return response()->json([
            'message' => 'Data pembelian berhasil diambil',
            'ringkasan' => [
                'diajukan' => $pembelian->where('status', 'DIAJUKAN')->count(),
                'menunggu_penerimaan' => $pembelian->where('status', 'DISETUJUI')->count(),
                'diterima' => $pembelian->where('status', 'DITERIMA')->count(),
                'total_diterima' => (float) $pembelian->where('status', 'DITERIMA')->sum('total_pembelian'),
            ],
            'data' => $data,
        ]);
    }

    /** Daftar bahan + supplier untuk dropdown form. */
    public function opsi()
    {
        return response()->json([
            'bahan' => DB::table('v_stok_bahan')->orderBy('nama')->get(['id', 'nama', 'warna', 'satuan', 'stok_tersedia', 'stok_minimum']),
            'supplier' => DB::table('supplier')->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:supplier,id'],
            'pesanan_id' => ['nullable', 'integer', 'exists:pesanan,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.bahan_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'item.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'item.*.harga_satuan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $id = DB::transaction(function () use ($v) {
                $id = DB::table('pembelian')->insertGetId([
                    'supplier_id' => $v['supplier_id'] ?? null,
                    'pesanan_id' => $v['pesanan_id'] ?? null,
                    'keterangan' => $v['keterangan'] ?? null,
                    'diajukan_oleh' => Auth::id(),
                ]);
                foreach ($v['item'] as $it) {
                    DB::table('pembelian_item')->insert([
                        'pembelian_id' => $id,
                        'bahan_id' => $it['bahan_id'],
                        'jumlah' => $it['jumlah'],
                        'harga_satuan' => $it['harga_satuan'],
                    ]);
                }

                return $id;
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Pengajuan pembelian berhasil dibuat',
            'data' => DB::table('v_pembelian')->where('id', $id)->first(),
        ], 201);
    }

    /**
     * Catat penerimaan (status DISETUJUI -> DITERIMA). jumlah_diterima per item
     * opsional; jika kosong dianggap diterima penuh. Trigger membuat transaksi
     * MASUK, jadi stok bertambah tepat satu kali.
     */
    public function terima(Request $request, int $id)
    {
        $v = $request->validate([
            'item' => ['nullable', 'array'],
            'item.*.id' => ['required_with:item', 'integer'],
            'item.*.jumlah_diterima' => ['required_with:item', 'numeric', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($id, $v) {
                // trigger memakai @id_pengguna untuk mencatat siapa yang bertindak
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);

                foreach ($v['item'] ?? [] as $it) {
                    DB::table('pembelian_item')
                        ->where('id', $it['id'])->where('pembelian_id', $id)
                        ->update(['jumlah_diterima' => $it['jumlah_diterima']]);
                }
                DB::table('pembelian')->where('id', $id)->update(['status' => 'DITERIMA']);
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Penerimaan tercatat, stok bertambah',
            'data' => DB::table('v_pembelian')->where('id', $id)->first(),
        ]);
    }
}
