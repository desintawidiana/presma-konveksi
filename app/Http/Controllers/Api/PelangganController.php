<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Support\AlurOrder;
use App\Support\NomorWhatsapp;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PelangganController extends Controller
{
    private const SUMBER = [
        'REKOMENDASI_TEMAN', 'INSTAGRAM', 'TIKTOK', 'IKLAN', 'FACEBOOK', 'LAINNYA',
    ];

    /**
     * Daftar pelanggan + statistik order tiap pelanggan (untuk halaman Customer).
     * Order BATAL tidak dihitung. Definisi memakai AlurOrder yang sama dengan
     * halaman Order dan Dashboard, jadi angkanya selalu konsisten:
     *  - jumlah_order  : semua order pelanggan selain BATAL
     *  - order_aktif   : SPK berjalan = sudah DIKONFIRMASI dan belum Selesai
     *  - total_pcs     : jumlah potong dari seluruh order
     *  - total_nilai   : jumlah nilai tagihan seluruh order (rupiah)
     *  - riwayat_order : 5 order terbaru
     *  - order_terakhir: waktu order terbaru dibuat
     */
    public function index()
    {
        $order = PesananController::queryOrder()
            ->where('o.status_order', '!=', 'BATAL')
            ->get(['o.no', 'o.kode_order', 'o.jenis_order', 'o.pelanggan_id', 'o.status_order',
                   'o.jumlah', 'o.total_pembayaran', 'o.dibuat_pada', 'o.tahap_saat_ini',
                   'o.nomor_invoice', 'o.dp', 'o.kekurangan', 'w.status_wo'])
            ->groupBy('pelanggan_id');

        $data = Pelanggan::orderBy('id', 'desc')->get()->map(function ($p) use ($order) {
            $milik = $order->get($p->id, collect());
            $p->jumlah_order = $milik->count();
            $p->order_aktif = $milik->filter(fn ($o) => $o->status_order === 'DIKONFIRMASI'
                && ($o->tahap_saat_ini ?? '') !== 'Selesai')->count();
            $p->total_pcs = (int) $milik->sum('jumlah');
            $p->total_nilai = (float) $milik->sum('total_pembayaran');
            $p->order_terakhir = $milik->max('dibuat_pada');
            $p->riwayat_order = $milik->sortByDesc('dibuat_pada')->take(5)->map(fn ($o) => [
                'id' => $o->no,
                'kode_order' => $o->kode_order,
                'jenis_order' => $o->jenis_order,
                'jumlah' => (int) $o->jumlah,
                'status' => AlurOrder::LABEL[AlurOrder::tahap($o)],
                'dibuat_pada' => $o->dibuat_pada,
            ])->values();

            return $p;
        });

        return response()->json([
            'message' => 'Data pelanggan berhasil diambil',
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $this->normalkanNomor($request);

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'no_whatsapp' => [
                'required', 'string', 'max:20',
                'regex:' . NomorWhatsapp::POLA,
                Rule::unique('pelanggan', 'no_whatsapp'),
            ],
            'instansi' => 'nullable|string|max:200',
            'sumber_informasi' => ['nullable', Rule::in(self::SUMBER)],
        ], $this->pesanValidasi());

        $pelanggan = Pelanggan::create($validated)->refresh();

        return response()->json([
            'message' => 'Data pelanggan berhasil ditambahkan',
            'data' => $pelanggan,
        ], 201);
    }

    public function show(Pelanggan $pelanggan)
    {
        return response()->json([
            'message' => 'Detail pelanggan berhasil diambil',
            'data' => $pelanggan,
        ]);
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $this->normalkanNomor($request);

        $validated = $request->validate([
            'nama' => 'sometimes|required|string|max:150',
            'no_whatsapp' => [
                'sometimes', 'required', 'string', 'max:20',
                'regex:' . NomorWhatsapp::POLA,
                Rule::unique('pelanggan', 'no_whatsapp')->ignore($pelanggan->id),
            ],
            'instansi' => 'sometimes|nullable|string|max:200',
            'sumber_informasi' => ['sometimes', 'nullable', Rule::in(self::SUMBER)],
        ], $this->pesanValidasi());

        $pelanggan->update($validated);

        return response()->json([
            'message' => 'Data pelanggan berhasil diperbarui',
            'data' => $pelanggan->fresh(),
        ]);
    }

    public function destroy(Pelanggan $pelanggan)
    {
        try {
            $pelanggan->delete();

            return response()->json([
                'message' => 'Data pelanggan berhasil dihapus',
            ]);
        } catch (QueryException $e) {
            // Foreign key: pelanggan masih punya pesanan.
            return response()->json([
                'message' => 'Pelanggan tidak dapat dihapus karena masih memiliki data terkait.',
            ], 409);
        }
    }

    /** 0857... / +62 857... -> 62857..., sebelum divalidasi. */
    private function normalkanNomor(Request $request): void
    {
        if ($request->has('no_whatsapp')) {
            $request->merge([
                'no_whatsapp' => NomorWhatsapp::normalisasi($request->input('no_whatsapp')),
            ]);
        }
    }

    private function pesanValidasi(): array
    {
        return [
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid (contoh: 085732240729).',
            'no_whatsapp.unique' => 'Nomor WhatsApp sudah terdaftar pada pelanggan lain.',
        ];
    }
}
