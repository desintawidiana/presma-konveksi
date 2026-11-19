<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    /** Daftar semua pembayaran (halaman Invoice & Pembayaran). */
    public function daftar()
    {
        $data = DB::table('pembayaran as b')
            ->join('invoice as i', 'i.id', '=', 'b.invoice_id')
            ->join('v_order as o', 'o.no', '=', 'b.pesanan_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'b.dicatat_oleh')
            ->orderByDesc('b.id')
            ->get([
                'b.id', 'b.pesanan_id', 'b.jenis', 'b.jumlah', 'b.tanggal_bayar', 'b.metode',
                'b.keterangan', 'b.bukti_bayar', 'i.nomor_invoice', 'o.kode_order',
                'o.customer', 'o.instansi', 'o.status_pembayaran', 'u.nama as dicatat_oleh',
            ])
            ->map(function ($row) {
                $row->bukti_url = $row->bukti_bayar ? Storage::disk('public')->url($row->bukti_bayar) : null;
                return $row;
            });

        return response()->json(['message' => 'Data pembayaran berhasil diambil', 'data' => $data]);
    }

    public function index(Pesanan $pesanan)
    {
        return response()->json([
            'message' => 'Data pembayaran berhasil diambil',
            'data' => [
                'ringkasan' => DB::table('v_pembayaran_order')
                    ->where('pesanan_id', $pesanan->id)->first(),
                'pembayaran' => Pembayaran::where('pesanan_id', $pesanan->id)
                    ->orderBy('id')->get(),
            ],
        ]);
    }

    /**
     * Catat DP / pelunasan. Trigger DB menolak bila invoice belum ada, order
     * BATAL, atau total pembayaran melebihi tagihan.
     */
    /**
     * Catat pembayaran. Bukti bayar (foto/PDF) bersifat opsional.
     * Aturan bisnis (harus ada invoice, tidak boleh melebihi total, order tidak
     * BATAL) dijaga trigger pembayaran_sebelum_insert di database.
     */
    public function store(Request $request, Pesanan $pesanan)
    {
        $validated = $request->validate($this->aturan() + [
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            // Ongkir yang baru diketahui saat pelunasan: ditambahkan ke tagihan invoice.
            'ongkir' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ]);
        $ongkir = (float) ($validated['ongkir'] ?? 0);
        unset($validated['bukti'], $validated['ongkir']);
        // Kolom tanggal_bayar & metode punya nilai bawaan di database; jangan kirim NULL.
        $validated = array_filter($validated, fn ($v) => $v !== null);

        $path = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti-bayar', 'public')
            : null;

        try {
            // Satu transaksi: ongkir (jika ada) dan pembayaran tersimpan bersama
            // atau dibatalkan bersama bila trigger database menolak.
            $pembayaran = DB::transaction(function () use ($validated, $pesanan, $path, $ongkir) {
                if ($ongkir > 0) {
                    Invoice::where('pesanan_id', $pesanan->id)->increment('biaya_tambahan', $ongkir);
                }

                return Pembayaran::create($validated + [
                    'pesanan_id' => $pesanan->id,
                    'bukti_bayar' => $path,
                    'dicatat_oleh' => Auth::id(),
                ])->refresh();
            });
        } catch (\Throwable $e) {
            // Database menolak (mis. melebihi total): jangan tinggalkan file yatim.
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat',
            'data' => $pembayaran,
            'ringkasan' => DB::table('v_pembayaran_order')
                ->where('pesanan_id', $pesanan->id)->first(),
        ], 201);
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate($this->aturan(sometimes: true));

        $pembayaran->update($validated);

        return response()->json([
            'message' => 'Pembayaran berhasil dikoreksi',
            'data' => $pembayaran->fresh(),
        ]);
    }

    public function destroy(Pembayaran $pembayaran)
    {
        $pembayaran->delete();

        return response()->json(['message' => 'Pembayaran berhasil dihapus']);
    }

    private function aturan(bool $sometimes = false): array
    {
        $wajib = $sometimes ? ['sometimes', 'required'] : ['required'];

        return [
            'jenis' => array_merge($wajib, [Rule::in(['DP', 'PELUNASAN'])]),
            'jumlah' => array_merge($wajib, ['numeric', 'gt:0']),
            'tanggal_bayar' => ['nullable', 'date'],
            'metode' => array_merge($sometimes ? ['sometimes'] : ['nullable'], [Rule::in(['TRANSFER', 'TUNAI', 'QRIS', 'LAINNYA'])]),
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
