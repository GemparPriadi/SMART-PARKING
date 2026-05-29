<?php

namespace App\Http\Controllers;

use App\Models\Gerbang;
use App\Models\KartuParkir;
use App\Models\Monitorings;
use App\Models\Riwayat;
use App\Models\Selot;
use Auth;
use Dotenv\Exception\ValidationException;
use Exception;
use Illuminate\Http\Request;
use App\Models\CardModel;
use App\Models\IotModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class AppController extends Controller
{
    public function index()
    {

    }
   public function gerbang(Request $req)
{
    try {
        $req->validate([
            'uid'      => 'required|string',
            'gerbang'  => 'required|boolean',
            'finalize' => 'nullable|boolean', // finalize saat MENUTUP
        ]);

        $card = KartuParkir::where('uid', $req->uid)->first();
        if (!$card) {
            return response()->json(['status' => false, 'message' => 'Kartu tidak ditemukan'], 404);
        }
        if ((int)$card->disable !== 1) {
            return response()->json(['status' => false, 'message' => 'Kartu nonaktif. Akses ditolak.'], 403);
        }

        // simpan status gerbang terakhir
        $gerbang = Gerbang::first() ?: new Gerbang();
        $gerbang->uid = $req->uid;
        $gerbang->gerbang = (bool)$req->gerbang;
        $gerbang->save();

        $finalInfo = null;

        // finalize HANYA jika gerbang MENUTUP dan finalize=1
        $shouldFinalize = ($req->boolean('finalize') === true) && ((int)$req->gerbang === 0);
        if ($shouldFinalize) {
            $openMasuk = Riwayat::where('uid', $req->uid)
                ->where('status', 'masuk')
                ->whereNull('keluar_at')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($openMasuk) {
                $now = now();
                $start = $openMasuk->masuk_at ?? $openMasuk->created_at;
                $diffSec = $now->diffInSeconds($start);
                $durasiMenit = intdiv($diffSec, 60);

                // tutup sesi MASUK
                $openMasuk->keluar_at = $now;
                $openMasuk->durasi_menit = $durasiMenit;
                // optional kalau ada kolom durasi_detik:
                // $openMasuk->durasi_detik = $diffSec;
                $openMasuk->save();

                // catat baris KELUAR (opsional pelengkap)
                $keluar = new Riwayat();
                $keluar->uid = $req->uid;
                $keluar->name = $card->name;
                $keluar->status = 'keluar';
                $keluar->masuk_at = $openMasuk->masuk_at;
                $keluar->keluar_at = $now;
                $keluar->durasi_menit = $durasiMenit;
                // $keluar->durasi_detik = $diffSec;
                $keluar->paired_id = $openMasuk->id;
                $keluar->save();

                $finalInfo = [
                    'durasi_detik' => $diffSec,
                    'durasi_menit' => $durasiMenit,
                ];

                // tampilkan pesan terima kasih saat sukses finalize
                $this->lcdMsg('Terima kasih', 'Keluar tercatat');
            }
        }

        return response()->json([
            'status'   => true,
            'message'  => $finalInfo ? 'Keluar difinalisasi.' : 'Data gerbang diproses.',
            'finalize' => $finalInfo
        ]);

    } catch (\Exception $e) {
        return response()->json(['status' => false, 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
    }
}





    public function addCard(Request $request)
    {
        try {
            // Validasi input
            $request->validate([
                'uid' => 'required|string',
                'email' => 'required|email',
                'name' => 'required|string',
            ]);

            // Cek apakah UID atau email sudah terdaftar
            $exists = KartuParkir::where('uid', $request->uid)
                ->orWhere('email', $request->email)
                ->first();

            if ($exists) {
                $message = 'UID atau Email sudah terdaftar.';
                if ($exists->uid === $request->uid && $exists->email === $request->email) {
                    $message = 'UID dan Email sudah terdaftar.';
                } elseif ($exists->uid === $request->uid) {
                    $message = 'UID sudah terdaftar.';
                } elseif ($exists->email === $request->email) {
                    $message = 'Email sudah terdaftar.';
                }

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 409); // Conflict
            }

            // Simpan kartu baru
            $card = KartuParkir::create([
                'uid' => $request->uid,
                'disable' => true,
                'email' => $request->email,
                'name' => $request->name
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Kartu berhasil ditambahkan.',
                'data' => $card
            ], 201); // Created

        } catch (ValidationException $e) {
            // Tangani error validasi khusus
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors()
            ], 422); // Unprocessable Entity
        } catch (Exception $e) {
            // Tangani error umum lainnya
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan.',
                'error' => $e->getMessage()
            ], 500); // Internal Server Error
        }
    }

    public function selot(Request $req)
    {
        $req->validate([
            'selot' => 'required|string',
            'status' => 'required|in:0,1' // biar bisa nerima dari ESP32
        ]);

        // Cek apakah slot sudah ada di DB
        $data = Selot::where('selot', $req->selot)->first();

        if ($data) {
            // Jika ada, update status-nya
            $data->status = $req->status;
            $data->save();

            return response()->json([
                'status' => true,
                'message' => 'Berhasil update status',
            ]);
        } else {
            // Jika belum ada, buat baru
            $new = new Selot();
            $new->selot = $req->selot;
            $new->status = $req->status;
            $new->save();

            return response()->json([
                'status' => true,
                'message' => 'Berhasil tambah slot baru',
            ]);
        }
    }

    public function cekSelotParkiran()
    {
        $data = Selot::all();
        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    public function editCard(Request $request)
{
    $request->validate([
        'uid' => 'required|string',
        'new_uid' => 'nullable|string', // UID baru (opsional)
        'email' => 'required|email',
        'name' => 'required|string',
        'disable' => 'required|boolean'
    ]);

    $card = KartuParkir::where('uid', $request->uid)->first();

    if (!$card) {
        return response()->json([
            'success' => false,
            'message' => 'Kartu tidak ditemukan.'
        ], 404);
    }

    // Cek jika UID baru sudah digunakan oleh kartu lain
    if ($request->has('new_uid') && $request->new_uid !== $request->uid) {
        $existingCard = KartuParkir::where('uid', $request->new_uid)->first();
        if ($existingCard) {
            return response()->json([
                'success' => false,
                'message' => 'UID baru sudah digunakan oleh kartu lain.'
            ], 409);
        }
    }

    // Cek jika email sudah digunakan oleh kartu lain
    if ($request->email !== $card->email) {
        $existingEmail = KartuParkir::where('email', $request->email)
                                   ->where('uid', '!=', $request->uid)
                                   ->first();
        if ($existingEmail) {
            return response()->json([
                'success' => false,
                'message' => 'Email sudah digunakan oleh kartu lain.'
            ], 409);
        }
    }

    // Update data
    $card->email = $request->email;
    $card->name = $request->name;
    $card->disable = $request->disable;
    
    // Update UID jika ada perubahan
    if ($request->has('new_uid') && $request->new_uid !== $request->uid) {
        $card->uid = $request->new_uid;
    }

    $card->save();

    return response()->json([
        'success' => true,
        'message' => 'Data berhasil diupdate.',
        'data' => $card
    ]);
}

    public function deleteCard(Request $request)
{
    $request->validate([
        'uid' => 'required|string',
    ]);

    $card = KartuParkir::where('uid', $request->uid)->first();

    if (!$card) {
        return response()->json([
            'success' => false,
            'message' => 'Kartu tidak ditemukan.'
        ], 404);
    }

    $card->delete();

    return response()->json([
        'success' => true,
        'message' => 'Kartu berhasil dihapus.'
    ]);
}



    public function monitoring(Request $request)
    {
        $request->validate([
            'tipe' => 'required|string',
            'nilai' => 'required|string',
        ]);

        //check
        $check = Monitorings::where('tipe', $request->tipe)->first();
        if ($check) {
            //update data
            $check->nilai = $request->nilai;
            $check->update();
            return response()->json([
                'status' => true,
                'message' => 'berhasil perbarui'
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'gagal perbarui'
            ], 400);
        }
    }


    public function realtimeMonitoring()
    {
        $monitorings = Monitorings::latest()->get();

        if ($monitorings->isNotEmpty()) {
            return response()->json([
                'status' => true,
                'data' => $monitorings
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Data monitoring tidak ditemukan!'
            ]);
        }
    }
    // from opsional
   public function checkCard(Request $request, $uid, $status, $from = null)
{
    try {
        $card = KartuParkir::where('uid', $uid)->first();
        if (!$card) {
            $this->lcdMsg('Kartu tdk terdaftar', null);
            return response()->json(['success' => false, 'message' => 'Kartu tidak terdaftar.'], 404);
        }
        if ((int)$card->disable !== 1) {
            $this->lcdMsg('Kartu tidak aktif', 'Akses ditolak');
            return response()->json(['success' => false, 'message' => 'Kartu nonaktif. Akses ditolak.'], 403);
        }

        $now = now();
        $MIN_KELUAR_GAP_SECONDS = 120; // ✅ jeda minimal 2 menit

        // simpan status gerbang fisik yang diminta device (buka/tutup)
        $gerbang = Gerbang::firstOrNew([]);
        $gerbang->uid = $uid;
        $gerbang->gerbang = (bool) $status; // akan dibetulkan di tiap cabang

        // apakah ada sesi MASUK yang belum ditutup utk UID ini?
        $openMasuk = Riwayat::where('uid', $uid)
            ->where('status', 'masuk')
            ->whereNull('keluar_at')
            ->orderBy('created_at', 'desc')
            ->first();

        // kalau from tidak dikirim, tentukan otomatis (ada openMasuk -> keluar; tidak ada -> masuk)
        $statusParkir = $from ?: ($openMasuk ? 'keluar' : 'masuk');

        // ===== TOLAK MASUK JIKA PENUH =====
        if ($statusParkir === 'masuk') {
            $slotKosong = Selot::where('status', 0)->count(); // 0 = kosong
            if ($slotKosong <= 0) {
                // tutup palang
                $gerbang->gerbang = false;
                $gerbang->save();

                $this->lcdMsg('Akses ditolak', 'Slot penuh');
                return response()->json([
                    'success'       => false,
                    'message'       => 'Parkiran penuh. Silakan tunggu.',
                    'reason'        => 'FULL',
                    'status_parkir' => 'ditolak',
                ], 409);
            }

            // catat MASUK
            $riw = new Riwayat();
            $riw->uid       = $uid;
            $riw->name      = $card->name;
            $riw->status    = 'masuk';
            $riw->masuk_at  = $now;
            $riw->save();

            // buka palang
            $gerbang->gerbang = true;
            $gerbang->save();

            $this->lcdMsg('Akses diterima', 'Silakan masuk');

            return response()->json([
                'success'       => true,
                'message'       => 'Masuk tercatat.',
                'status_parkir' => 'masuk',
                'data'          => $riw,
            ], 200);
        }

        // ===== KELUAR =====
        if (!$openMasuk) {
            // tidak ada sesi masuk terbuka → auto-fix jadi masuk
            $riw = new Riwayat();
            $riw->uid       = $uid;
            $riw->name      = $card->name;
            $riw->status    = 'masuk';
            $riw->masuk_at  = $now;
            $riw->save();

            $gerbang->gerbang = true; // tetap buka
            $gerbang->save();

            $this->lcdMsg('Akses diterima', 'Silakan masuk');

            return response()->json([
                'success'       => true,
                'message'       => 'Masuk tercatat (auto-fix).',
                'status_parkir' => 'masuk',
                'data'          => $riw,
            ], 200);
        }

        // ✅ Ada sesi masuk → cek jeda minimal
        $start = $openMasuk->masuk_at ?? $openMasuk->created_at;
        $elapsedSec = $now->diffInSeconds($start);
        if ($elapsedSec < $MIN_KELUAR_GAP_SECONDS) {
            $remain = $MIN_KELUAR_GAP_SECONDS - $elapsedSec;
            $gerbang->gerbang = false; // palang tetap tutup
            $gerbang->save();

            // Pesan LCD (pakai menit dibulatkan ke atas)
            $sisaMenit = (int) ceil($remain / 60);
            $this->lcdMsg('Belum 2 menit', "Tunggu ~{$sisaMenit} mnt");

            return response()->json([
                'success'       => true,
                'message'       => 'Keluar dikunci: belum 2 menit sejak masuk.',
                'status_parkir' => 'keluar_locked',   // 🔑 dibaca oleh ESP32
                'wait_seconds'  => $remain,
                'since_seconds' => $elapsedSec,
            ], 200);
        }

        // Lewat dari 2 menit → siapkan keluar (pending), palang dibuka
        $gerbang->gerbang = true;
        $gerbang->save();

        $this->lcdMsg('Akses diterima', 'Silakan keluar');

        return response()->json([
            'success'       => true,
            'message'       => 'Keluar dipersiapkan. Tercatat saat palang menutup.',
            'status_parkir' => 'keluar_pending',
        ], 200);

    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
    }
}





    public function showRiwayat(Request $request, $uid = null)
{
    try {
        $bulan = $request->query('bulan'); // YYYY-MM (opsional)
        $scope = $request->query('scope'); // 'user' | null
        $all   = $request->query('all');   // '1' hanya untuk ADMIN FE

        // validasi format bulan
        if (!empty($bulan) && !preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            return response()->json([
                'success' => false,
                'message' => "Format 'bulan' harus YYYY-MM (contoh: 2025-08)."
            ], 422);
        }

        // 🔐 Jika scope=user dan UID kosong -> jangan kembalikan apapun
        if ($scope === 'user' && empty($uid)) {
            return response()->json(['success' => true, 'data' => []], 200);
        }

        // 🔐 DEFAULT BARU:
        // TANPA UID & TANPA BULAN TIDAK AKAN mengembalikan semua data,
        // KECUALI ada query ?all=1 (khusus dipakai FE admin).
        if (empty($uid) && empty($bulan) && $all !== '1') {
            return response()->json(['success' => true, 'data' => []], 200);
        }

        // ===== FILTER SESUAI KOMBINASI =====
        if (!empty($uid) && !empty($bulan)) {
            [$year, $month] = explode('-', $bulan);
            $riwayat = \App\Models\Riwayat::where('uid', $uid)
                ->whereYear('created_at', (int)$year)
                ->whereMonth('created_at', (int)$month)
                ->orderBy('created_at', 'desc')
                ->get();
        } elseif (!empty($uid)) {
            $riwayat = \App\Models\Riwayat::where('uid', $uid)
                ->orderBy('created_at', 'desc')
                ->get();
        } elseif (!empty($bulan)) {
            [$year, $month] = explode('-', $bulan);
            $riwayat = \App\Models\Riwayat::whereYear('created_at', (int)$year)
                ->whereMonth('created_at', (int)$month)
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            // sampai sini berarti all=1 → khusus admin FE
            $riwayat = \App\Models\Riwayat::orderBy('created_at', 'desc')->get();
        }

        return response()->json(['success' => true, 'data' => $riwayat], 200);

    } catch (\Exception $e) {
        \Log::error('Error di showRiwayat: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
        ], 500);
    }
}


    public function exportRiwayat(Request $request)
{
    // --- auth & role guard ---
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    $user = Auth::user();
    $isAdmin = ($user->role ?? '') === 'admin';

    // --- params ---
    $bulan = $request->query('bulan'); // YYYY-MM (opsional)
    $uid   = $request->query('uid');   // admin-only (opsional)

    // validasi bulan
    if (!empty($bulan) && !preg_match('/^\d{4}-\d{2}$/', $bulan)) {
        return response('Format "bulan" harus YYYY-MM', 422);
    }

    // --- tentukan filter UID ---
    if ($isAdmin) {
        // admin bisa pakai uid (opsional). kalau kosong -> semua UID
        $filterUid = $uid ?: null;
    } else {
        // non-admin: wajib pakai UID miliknya (mapping dari email user)
        $kartu = \App\Models\KartuParkir::where('email', $user->email)->first();
        if (!$kartu) {
            return response('Kartu untuk user ini tidak ditemukan', 403);
        }
        $filterUid = $kartu->uid;
    }

    // --- query data ---
    $q = \App\Models\Riwayat::query();
    if ($filterUid) $q->where('uid', $filterUid);

    if (!empty($bulan)) {
        [$year, $month] = explode('-', $bulan);
        $q->whereYear('created_at', (int)$year)->whereMonth('created_at', (int)$month);
    }

    $q->orderBy('created_at', 'desc');
    $rows = $q->get();

    // --- siapkan stream CSV ---
    $filenameParts = ['riwayat'];
    if ($isAdmin) {
        $filenameParts[] = 'admin';
        if ($filterUid) $filenameParts[] = $filterUid;
    } else {
        $filenameParts[] = 'user';
        $filenameParts[] = $filterUid;
    }
    if (!empty($bulan)) $filenameParts[] = $bulan;
    $filenameParts[] = now()->format('Ymd_His');
    $filename = implode('_', $filenameParts).'.csv';

    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"$filename\"",
    ];

    return response()->streamDownload(function () use ($rows) {
        $out = fopen('php://output', 'w');

        // BOM UTF-8 biar Excel nggak berantakan
        fwrite($out, "\xEF\xBB\xBF");

        // header CSV
        fputcsv($out, [
            'No', 'Name', 'UID', 'Status',
            'Masuk At', 'Keluar At',
            'Durasi Menit', 'Durasi Detik',
            'Dibuat (created_at)'
        ]);

        $i = 1;
        foreach ($rows as $r) {
            // fallback durasi_detik kalau kosong tapi punya timestamp
            $durasiDetik = $r->durasi_detik;
            if (is_null($durasiDetik) && $r->masuk_at && $r->keluar_at) {
                try {
                    $start = \Illuminate\Support\Carbon::parse($r->masuk_at);
                    $end   = \Illuminate\Support\Carbon::parse($r->keluar_at);
                    $durasiDetik = $end->diffInSeconds($start);
                } catch (\Throwable $e) {
                    $durasiDetik = null;
                }
            }

            fputcsv($out, [
                $i++,
                $r->name,
                $r->uid,
                $r->status,
                $r->masuk_at,
                $r->keluar_at,
                $r->durasi_menit,
                $durasiDetik,
                $r->created_at,
            ]);
        }
        fclose($out);
    }, $filename, $headers);
}


    public function statusGerbang()
{
    try {
        $gerbang = Gerbang::orderBy('created_at', 'desc')->first();
        $lcd = Cache::get('lcd_msg', null);

        if ($gerbang) {
            return response()->json([
                'status' => true,
                'data'   => $gerbang,
                'lcd'    => $lcd,   // kirim pesan LCD (jika ada)
            ]);
        } else {
            return response()->json([
                'status'  => false,
                'message' => 'Data gerbang tidak ditemukan.'
            ], 404);
        }
    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}



    public function listCard()
    {
        $cards = KartuParkir::all();

        if ($cards->isNotEmpty()) {
            return response()->json([
                'status' => true,
                'data' => $cards
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'tidak ada.'
        ]);
    }

    public function addIot(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'status' => 'nullable|in:1,0,true,false',
            ]);

            $data['status'] = $data['status'] ?? false;

            $iot = IotModel::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Perangkat IoT berhasil ditambahkan.',
                'data' => $iot,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan perangkat.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateIot(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'status' => 'nullable',
        ]);

        // Cari data berdasarkan nama
        $iot = IotModel::where('name', $request->name)->first();

        if (!$iot) {
            return response()->json([
                'success' => false,
                'message' => 'Perangkat tidak ditemukan.',
            ], 404);
        }

        // Normalisasi nilai status ke dalam bentuk integer 1/0
        if (!is_null($request->status)) {
            $status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            $iot->status = $status;
            $iot->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Status perangkat berhasil diupdate.',
            'data' => $iot,
        ]);
    }


    private function lcdMsg(string $msg, ?string $detail = null): void
{
    Cache::put('lcd_msg', [
        'msg'    => $msg,
        'detail' => $detail,
        'ts'     => now()->timestamp, // penanda pesan baru
    ], now()->addMinutes(5));
}


    public function listIot()
    {
        $iot = IotModel::all();

        return response()->json([
            'success' => true,
            'message' => 'Daftar perangkat IoT.',
            'data' => $iot
        ], 200);
    }
}
