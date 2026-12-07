<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Work Order (WO). Satu pesanan hanya punya satu WO (pesanan_id UNIQUE).
 * Nomor WO dibentuk database ("WO-<id pesanan>"). Syarat membuat WO (invoice
 * sudah ada dan DP tercatat) dijaga trigger wo_sebelum_insert.
 * Alur status: DIBUAT (siap diteruskan) -> DITERUSKAN (sudah ke Tim Produksi).
 */
class WorkOrderController extends Controller
{
    /** Daftar semua WO untuk halaman Work Order. */
    public function index()
    {
        $data = DB::table('work_order as w')
            ->join('v_work_order as v', 'v.nomor_wo', '=', 'w.nomor_wo')
            ->leftJoin('pengguna as u', 'u.id', '=', 'w.dibuat_oleh')
            ->orderByDesc('w.id')
            ->get([
                'w.id', 'w.pesanan_id', 'w.nomor_wo', 'w.tanggal_wo', 'w.status_wo',
                'w.desainer', 'w.berkas_wo', 'w.catatan_produksi', 'u.nama as dibuat_oleh',
                'v.kode_order', 'v.customer', 'v.instansi', 'v.jenis_produk', 'v.jumlah',
                'v.tahap_saat_ini', 'v.deadline',
            ])
            ->map(fn ($row) => $this->tambahTautanBerkas($row));

        return response()->json(['message' => 'Data work order berhasil diambil', 'data' => $data]);
    }

    /**
     * Order yang SIAP dibuatkan WO: punya invoice, sudah ada pembayaran (DP),
     * belum punya WO, dan belum dibatalkan.
     */
    public function siap()
    {
        $query = DB::table('v_order as o')
            ->join('invoice as i', 'i.pesanan_id', '=', 'o.no')
            ->leftJoin('work_order as w', 'w.pesanan_id', '=', 'o.no')
            ->whereNull('w.id')
            ->where('o.status_order', '<>', 'BATAL')
            ->where('o.total_dibayar', '>', 0)
            ->orderBy('o.no');

        // CS hanya melihat tugas untuk order yang dipegangnya; Owner melihat semuanya.
        if (!in_array('OWNER', explode(',', (string) Auth::user()->peran), true)) {
            $query->join('pesanan as ps', 'ps.id', '=', 'o.no')->where('ps.ditangani_oleh', Auth::id());
        }

        $data = $query->get(['o.no as pesanan_id', 'o.kode_order', 'o.customer', 'o.instansi',
                   'o.jenis_order as jenis_produk', 'o.jumlah']);

        return response()->json(['message' => 'Order siap dibuatkan WO berhasil diambil', 'data' => $data]);
    }

    public function show(Pesanan $pesanan)
    {
        $wo = WorkOrder::where('pesanan_id', $pesanan->id)->first();

        if (!$wo) {
            return response()->json(['message' => 'Work Order belum dibuat untuk order ini.'], 404);
        }

        return response()->json([
            'message' => 'Work Order berhasil diambil',
            'data' => $this->detail($wo),
        ]);
    }

    /**
     * Buat WO. Berkas WO boleh berupa unggahan file (PDF/gambar) ATAU tautan
     * (mis. Google Drive), tidak keduanya.
     */
    public function store(Request $request, Pesanan $pesanan)
    {
        $validated = $request->validate([
            'desainer' => ['nullable', 'string', 'max:100'],
            'catatan_produksi' => ['nullable', 'string', 'max:2000'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,zip', 'max:20480'],
            'tautan_berkas' => ['nullable', 'url', 'max:255', 'required_without_all:berkas'],
        ], [
            'tautan_berkas.required_without_all' => 'Unggah berkas atau isi tautan berkas Work Order.',
            'berkas.max' => 'Ukuran berkas maksimal 20 MB. Untuk file lebih besar, gunakan tautan (mis. Google Drive).',
            'berkas.uploaded' => 'Berkas gagal diunggah. Ukurannya kemungkinan melebihi batas server (20 MB). Gunakan tautan untuk file lebih besar.',
            'berkas.mimes' => 'Format berkas harus PDF, JPG, PNG, WEBP, DOC, DOCX, atau ZIP.',
            'tautan_berkas.url' => 'Tautan berkas tidak valid (harus diawali http:// atau https://).',
        ]);

        if (WorkOrder::where('pesanan_id', $pesanan->id)->exists()) {
            return response()->json(['message' => 'Work Order untuk order ini sudah dibuat.'], 409);
        }

        $path = $request->hasFile('berkas')
            ? $request->file('berkas')->store('berkas-wo', 'public')
            : ($validated['tautan_berkas'] ?? null);

        try {
            $wo = WorkOrder::create([
                'pesanan_id' => $pesanan->id,
                'desainer' => $validated['desainer'] ?? null,
                'berkas_wo' => $path,
                'catatan_produksi' => $validated['catatan_produksi'] ?? null,
                'dibuat_oleh' => Auth::id(),
            ])->refresh();
        } catch (\Throwable $e) {
            if ($request->hasFile('berkas') && $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        return response()->json([
            'message' => 'Work Order berhasil dibuat',
            'data' => $this->detail($wo),
        ], 201);
    }

    public function teruskan(WorkOrder $workOrder)
    {
        if ($workOrder->status_wo === 'DITERUSKAN') {
            return response()->json(['message' => 'Work Order sudah diteruskan.'], 409);
        }

        $workOrder->update(['status_wo' => 'DITERUSKAN']);

        return response()->json([
            'message' => 'Work Order diteruskan ke Tim Produksi',
            'data' => $this->detail($workOrder->fresh()),
        ]);
    }

    /** Hapus WO hanya selama belum diteruskan ke produksi. */
    public function destroy(WorkOrder $workOrder)
    {
        if ($workOrder->status_wo === 'DITERUSKAN') {
            return response()->json([
                'message' => 'Work Order yang sudah diteruskan ke produksi tidak bisa dihapus.',
            ], 422);
        }

        $berkas = $workOrder->berkas_wo;
        $workOrder->delete();

        if ($berkas && !preg_match('#^https?://#i', $berkas)) {
            Storage::disk('public')->delete($berkas);
        }

        return response()->json(['message' => 'Work Order berhasil dihapus']);
    }

    private function detail(WorkOrder $wo)
    {
        $row = DB::table('v_work_order')->where('nomor_wo', $wo->nomor_wo)->first();

        if (!$row) {
            return $wo;
        }

        // v_work_order tidak memuat kolom tambahan dari tabel work_order.
        $row->id = $wo->id;
        $row->status_wo = $wo->status_wo;
        $row->desainer = $wo->desainer;
        $row->berkas_wo = $wo->berkas_wo;

        return $this->tambahTautanBerkas($row);
    }

    /** berkas_wo berisi path file (disk public) atau tautan http(s); ubah jadi URL yang bisa dibuka. */
    private function tambahTautanBerkas(object $row): object
    {
        $b = $row->berkas_wo ?? null;
        $row->berkas_url = !$b ? null : (preg_match('#^https?://#i', $b) ? $b : Storage::disk('public')->url($b));
        $row->berkas_jenis = !$b ? null : (preg_match('#^https?://#i', $b) ? 'TAUTAN' : 'FILE');

        return $row;
    }
}
