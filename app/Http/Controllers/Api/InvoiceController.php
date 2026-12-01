<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Invoice. Satu pesanan hanya punya satu invoice (kolom pesanan_id UNIQUE).
 *
 * Pembagian tugas (penting untuk dijelaskan saat sidang):
 *  - Laravel   : validasi input, siapa yang boleh mengakses, bentuk respons JSON.
 *  - Database  : nomor invoice, deskripsi produk, total tagihan, dan aturan bisnis
 *                (trigger invoice_sebelum_insert + view v_invoice).
 * Karena itu nomor dan total TIDAK dikirim dari frontend.
 */
class InvoiceController extends Controller
{
    /** Daftar semua invoice (halaman Invoice & Pembayaran). */
    public function index()
    {
        $data = DB::table('invoice as i')
            ->join('v_invoice as v', 'v.nomor_invoice', '=', 'i.nomor_invoice')
            ->leftJoin('pengguna as u', 'u.id', '=', 'i.dibuat_oleh')
            ->orderByDesc('i.id')
            ->get([
                'i.id', 'i.pesanan_id', 'v.nomor_invoice', 'v.kode_order', 'v.tanggal_invoice',
                'v.customer', 'v.instansi', 'v.produk', 'v.jumlah', 'v.harga_satuan',
                'v.subtotal', 'v.diskon', 'v.biaya_tambahan', 'v.total', 'v.total_dibayar',
                'v.balance_due', 'v.status_pembayaran', 'u.nama as dibuat_oleh',
            ]);

        return response()->json(['message' => 'Data invoice berhasil diambil', 'data' => $data]);
    }

    /**
     * Order yang SIAP diberi invoice: sudah DIKONFIRMASI, belum punya invoice,
     * serta harga satuan dan rincian ukuran sudah lengkap.
     * Sekaligus mengirim rincian ukuran sebagai item invoice.
     */
    public function siap()
    {
        $query = DB::table('v_order as o')
            ->leftJoin('invoice as i', 'i.pesanan_id', '=', 'o.no')
            ->where('o.status_order', 'DIKONFIRMASI')
            ->whereNull('i.id')
            ->whereNotNull('o.harga_satuan')
            ->where('o.jumlah', '>', 0)
            ->orderBy('o.no');

        // CS hanya melihat tugas untuk order yang dipegangnya; Owner melihat semuanya.
        if (!in_array('OWNER', explode(',', (string) Auth::user()->peran), true)) {
            $query->join('pesanan as ps', 'ps.id', '=', 'o.no')->where('ps.ditangani_oleh', Auth::id());
        }

        $orders = $query->get(['o.no as pesanan_id', 'o.kode_order', 'o.customer', 'o.instansi',
                   'o.jenis_order', 'o.bahan', 'o.jumlah', 'o.harga_satuan']);

        $ukuran = DB::table('ukuran_pesanan')
            ->whereIn('pesanan_id', $orders->pluck('pesanan_id'))
            ->orderBy('pesanan_id')->orderBy('ukuran')
            ->get(['pesanan_id', 'ukuran', 'jumlah'])
            ->groupBy('pesanan_id');

        foreach ($orders as $o) {
            $o->ukuran = $ukuran->get($o->pesanan_id, collect())->values();
        }

        return response()->json(['message' => 'Order siap diinvoice berhasil diambil', 'data' => $orders]);
    }

    public function show(Pesanan $pesanan)
    {
        $invoice = $this->ambilInvoice($pesanan);

        if (!$invoice) {
            return response()->json(['message' => 'Invoice belum dibuat untuk order ini.'], 404);
        }

        return response()->json(['message' => 'Invoice berhasil diambil', 'data' => $invoice]);
    }

    public function store(Request $request, Pesanan $pesanan)
    {
        $input = $request->validate([
            'tanggal_invoice' => ['nullable', 'date'],
            'diskon' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        if (Invoice::where('pesanan_id', $pesanan->id)->exists()) {
            return response()->json(['message' => 'Invoice untuk order ini sudah dibuat.'], 409);
        }

        Invoice::create([
            'pesanan_id' => $pesanan->id,
            'tanggal_invoice' => $input['tanggal_invoice'] ?? now()->toDateString(),
            'diskon' => $input['diskon'] ?? 0,
            'biaya_tambahan' => $input['biaya_tambahan'] ?? 0,
            'dibuat_oleh' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Invoice berhasil dibuat',
            'data' => $this->ambilInvoice($pesanan),
        ], 201);
    }

    public function destroy(Pesanan $pesanan)
    {
        $invoice = Invoice::where('pesanan_id', $pesanan->id)->first();

        if (!$invoice) {
            return response()->json(['message' => 'Invoice belum dibuat untuk order ini.'], 404);
        }

        $invoice->delete();

        return response()->json(['message' => 'Invoice berhasil dibatalkan']);
    }

    private function ambilInvoice(Pesanan $pesanan)
    {
        return DB::table('v_invoice')
            ->where('nomor_invoice', $pesanan->fresh()->kode_order)
            ->first();
    }
}
