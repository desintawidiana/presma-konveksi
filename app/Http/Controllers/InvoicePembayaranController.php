<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman Invoice & Pembayaran (CS).
 * Controller ini hanya MEMBACA database dan menyusun tiga larik ($orders,
 * $invoices, $payments) yang dipakai halaman. Penyimpanan (buat invoice,
 * catat pembayaran) dilakukan lewat API: InvoiceController & PembayaranController.
 */
class InvoicePembayaranController extends Controller
{
    private const METODE = [
        'TRANSFER' => 'Transfer Bank', 'TUNAI' => 'Tunai', 'QRIS' => 'QRIS', 'LAINNYA' => 'Lainnya',
    ];

    public function index()
    {
        if (!str_contains((string) Auth::user()->peran, 'CS')) {
            abort(403, 'Kamu tidak memiliki akses ke halaman Invoice & Pembayaran.');
        }

        // Hanya order DIKONFIRMASI yang bisa ditagih.
        $rows = DB::table('v_order')->where('status_order', 'DIKONFIRMASI')->orderBy('no')->get();
        $ids = $rows->pluck('no');

        $ukuran = DB::table('ukuran_pesanan')->whereIn('pesanan_id', $ids)
            ->orderBy('pesanan_id')->orderBy('ukuran')->get(['pesanan_id', 'ukuran', 'jumlah'])->groupBy('pesanan_id');

        $orders = $rows->map(fn ($o) => [
            'id'          => $o->kode_order,
            'pesanan_id'  => (int) $o->no,
            'customer'    => $o->customer,
            'product'     => $o->jenis_order,
            'qty'         => (int) $o->jumlah,
            'spec'        => $o->bahan ?: '-',
            'unit_price'  => $o->harga_satuan !== null ? (float) $o->harga_satuan : null,
            'sizes'       => $ukuran->get($o->no, collect())
                ->map(fn ($u) => ['size' => $u->ukuran, 'qty' => (int) $u->jumlah])->values()->all(),
        ])->values()->all();

        $byId = $rows->keyBy('no');
        $invoiceRows = DB::table('invoice as i')
            ->leftJoin('pengguna as u', 'u.id', '=', 'i.dibuat_oleh')
            ->whereIn('i.pesanan_id', $ids)->orderBy('i.id')
            ->get(['i.pesanan_id', 'i.nomor_invoice', 'i.deskripsi_produk', 'i.tanggal_invoice',
                   'i.diskon', 'i.biaya_tambahan', 'u.nama as dibuat_oleh']);

        $invoices = $invoiceRows->map(function ($i) use ($byId, $ukuran) {
            $o = $byId->get($i->pesanan_id);
            $harga = (float) ($o->harga_satuan ?? 0);
            $items = $ukuran->get($i->pesanan_id, collect())->map(fn ($u) => [
                'name' => $o->jenis_order, 'variant' => $u->ukuran, 'qty' => (int) $u->jumlah, 'price' => $harga,
            ])->values()->all();

            return [
                'number'       => $i->nomor_invoice,
                'order_id'     => $o->kode_order,
                'date'         => (string) $i->tanggal_invoice,
                'description'  => $i->deskripsi_produk,
                'items'        => $items,
                'discount'     => (float) $i->diskon,
                'shipping_fee' => (float) $i->biaya_tambahan,
                'created_by'   => $i->dibuat_oleh ?? 'Customer Service',
            ];
        })->values()->all();

        $payments = DB::table('pembayaran as b')
            ->join('invoice as i', 'i.id', '=', 'b.invoice_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'b.dicatat_oleh')
            ->whereIn('b.pesanan_id', $ids)->orderBy('b.id')
            ->get(['b.id', 'i.nomor_invoice', 'b.jenis', 'b.jumlah', 'b.tanggal_bayar', 'b.dibuat_pada',
                   'b.metode', 'b.keterangan', 'b.bukti_bayar', 'u.nama as dicatat_oleh'])
            ->map(fn ($p) => [
                'id'         => (int) $p->id,
                'invoice'    => $p->nomor_invoice,
                'date'       => (string) $p->tanggal_bayar,
                'time'       => substr((string) $p->dibuat_pada, 11, 5),
                'type'       => $p->jenis,
                'amount'     => (float) $p->jumlah,
                'method'     => self::METODE[$p->metode] ?? $p->metode,
                'by'         => $p->dicatat_oleh ?? 'CS',
                'note'       => $p->keterangan ?? '',
                'proofName'  => $p->bukti_bayar ? basename($p->bukti_bayar) : '',
                'proofUrl'   => $p->bukti_bayar ? Storage::disk('public')->url($p->bukti_bayar) : '',
            ])->values()->all();

        return view('cs.invoice-pembayaran', compact('orders', 'invoices', 'payments'));
    }
}
