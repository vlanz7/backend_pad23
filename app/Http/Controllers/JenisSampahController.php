<?php 

namespace App\Http\Controllers; 

use App\Models\JenisSampah; 
use App\Models\LogAktivitas; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use DateTimeInterface; 

class JenisSampahController extends Controller 
{ 
    private function formatTimestampsWib($data)
    {
        if ($data instanceof \Illuminate\Contracts\Support\Arrayable) {
            $data = $data->toArray();
        }
        if (!is_array($data)) {
            return $data;
        }
        foreach ($data as $key => $value) {
            if (in_array($key, ['created_at', 'updated_at'], true) && $value !== null && $value !== '') {
                if ($value instanceof DateTimeInterface) {
                    $data[$key] = Carbon::instance($value)
                        ->setTimezone('Asia/Jakarta')
                        ->format('Y-m-d H:i:s');
                } elseif (is_string($value)) {
                    $data[$key] = Carbon::parse($value, 'UTC')
                        ->setTimezone('Asia/Jakarta')
                        ->format('Y-m-d H:i:s');
                }
            } elseif (is_array($value)
                || $value instanceof \Illuminate\Contracts\Support\Arrayable) {
                $data[$key] = $this->formatTimestampsWib($value);
            }
        }
        return $data;
    }

    private function catatLog(string $aksi, string $entitas, int $idEntitas, $dataLama = null,
    $dataBaru = null, ?string $keterangan = null): void
    {
        LogAktivitas::create([
            'id_admin' => Auth::user()->id_admin,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'id_entitas' => $idEntitas,
            'data_lama' => $dataLama === null ? null : json_encode($dataLama, JSON_UNESCAPED_UNICODE),
            'data_baru' => $dataBaru === null ? null : json_encode($dataBaru, JSON_UNESCAPED_UNICODE),
            'keterangan' => $keterangan,
        ]);
    }

    public function index(Request $request) 
    {
        $limit = min((int) $request->query('limit', 10), 10);
        $jenisSampah = JenisSampah::orderBy('id_jenis_sampah', 'asc')->paginate($limit, ['*'], 'page', $request->query('page', 1));
        $jenisSampah->setCollection($jenisSampah->getCollection()->map(fn ($item) => $item->except(['updated_by'])));
        return response()->json([ 
            'status' => true, 
            'message' => 'Daftar jenis sampah berhasil diambil.', 
            'data' => $this->formatTimestampsWib($jenisSampah)
        ], 200); 
    } 

    public function store(Request $request) 
    { 
        $validator = Validator::make($request->all(), [ 
            'nama_sampah' => 'required|string|max:255', 
            'satuan_massa' => 'required|string|max:255', 
            'tarif_jasa_pengelolaan' => 'required|numeric|min:0', 
        ]); 
        if ($validator->fails()) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Data yang diberikan tidak valid.', 
                'errors' => $validator->errors() 
            ], 422); 
        } 
        $jenisSampah = DB::transaction(function () use ($request) { 
            $jenisSampah = JenisSampah::create([ 
                'updated_by' => $request->user()->id_admin,
                'nama_sampah' => $request->nama_sampah, 
                'satuan_massa' => $request->satuan_massa, 
                'tarif_jasa_pengelolaan' => $request->tarif_jasa_pengelolaan, 
            ]); 
            $dataBaru = [
                'nama_sampah' => $jenisSampah->nama_sampah,
                'satuan_massa' => $jenisSampah->satuan_massa,
                'tarif_jasa_pengelolaan' => $jenisSampah->tarif_jasa_pengelolaan
            ];
            $this->catatLog(
                'create',
                'jenis_sampah',
                $jenisSampah->id_jenis_sampah,
                null,
                $dataBaru,
                'Menambahkan jenis sampah baru.'
            );
            return $jenisSampah; 
        }); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Jenis sampah berhasil ditambahkan.', 
            'data' => $this->formatTimestampsWib($jenisSampah->except(['updated_by']))
        ], 201); 
    } 

    public function update(Request $request, $id) 
    { 
        $jenisSampah = JenisSampah::find($id); 
        if (!$jenisSampah) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Jenis sampah tidak ditemukan.', 
                'data' => null 
            ], 404); 
        } 
        $validator = Validator::make($request->all(), [ 
            'nama_sampah' => 'required|string|max:255', 
            'satuan_massa' => 'required|string|max:255', 
            'tarif_jasa_pengelolaan' => 'required|numeric|min:0', 
        ]); 
        if ($validator->fails()) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Data yang diberikan tidak valid.', 
                'errors' => $validator->errors() 
            ], 422); 
        } 

        $dataLama = [ 
            'nama_sampah' => $jenisSampah->nama_sampah, 
            'satuan_massa' => $jenisSampah->satuan_massa, 
            'tarif_jasa_pengelolaan' => $jenisSampah->tarif_jasa_pengelolaan 
        ]; 
        $dataBaru = [ 
            'nama_sampah' => $request->nama_sampah, 
            'satuan_massa' => $request->satuan_massa, 
            'tarif_jasa_pengelolaan' => $request->tarif_jasa_pengelolaan 
        ]; 

        DB::transaction(function () use ($jenisSampah, $dataLama, $dataBaru, $request) { 
            $jenisSampah->update([ 
                'updated_by' => $request->user()->id_admin,
                'nama_sampah' => $dataBaru['nama_sampah'], 
                'satuan_massa' => $dataBaru['satuan_massa'], 
                'tarif_jasa_pengelolaan' => $dataBaru['tarif_jasa_pengelolaan'], 
            ]); 

            if ($dataLama != $dataBaru) { 
                $this->catatLog(
                    'update',
                    'jenis_sampah',
                    $jenisSampah->id_jenis_sampah,
                    $dataLama,
                    $dataBaru,
                    'Memperbarui data jenis sampah.'
                ); 
            } 
        }); 
        $jenisSampah->refresh(); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Jenis sampah berhasil diperbarui.', 
            'data' => $this->formatTimestampsWib($jenisSampah->except(['updated_by']))
        ], 200); 
    } 

    public function destroy($id)
    {
        $jenisSampah = JenisSampah::find($id);
        if (!$jenisSampah) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis sampah tidak ditemukan.',
                'data' => null
            ], 404);
        }

        // Cek apakah jenis sampah masih digunakan dalam pengumpulan yang belum lunas
        $sedangDalamPengumpulan = DB::table('detail_pengumpulan_sampah as detail')
            ->join(
                'pengumpulan_sampah as pengumpulan',
                'detail.id_pengumpulan_sampah',
                '=',
                'pengumpulan.id_pengumpulan_sampah'
            )
            ->leftJoin(
                'pembayaran',
                'pengumpulan.id_pengumpulan_sampah',
                '=',
                'pembayaran.id_pengumpulan_sampah'
            )
            ->where('detail.id_jenis_sampah', $id)
            ->where(function ($query) {
                $query->whereNull('pembayaran.id_pembayaran')
                    ->orWhere('pembayaran.status', '!=', 'Lunas');
            })
            ->exists();

        // Cek apakah jenis sampah masih digunakan dalam pengolahan yang belum selesai
        $sedangDalamPengolahan = DB::table('detail_pengolahan_sampah as detail')
            ->join(
                'komposisi_olahan as komposisi',
                'detail.id_komposisi',
                '=',
                'komposisi.id_komposisi'
            )
            ->join(
                'pengolahan_sampah as pengolahan',
                'detail.id_olah_sampah',
                '=',
                'pengolahan.id_olah_sampah'
            )
            ->where('komposisi.id_jenis_sampah', $id)
            ->where('pengolahan.status', 'Sedang Diolah')
            ->exists();
        if ($sedangDalamPengumpulan || $sedangDalamPengolahan) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis sampah sedang digunakan dalam proses pengumpulan atau pengolahan yang belum selesai. Selesaikan proses tersebut terlebih dahulu sebelum menghapus data.',
                'data' => null
            ], 409);
        }
        // Cek apakah jenis sampah pernah digunakan
        $pernahDigunakan = DB::table('detail_pengumpulan_sampah')
            ->where('id_jenis_sampah', $id)
            ->exists()
            || DB::table('komposisi_olahan')
                ->where('id_jenis_sampah', $id)
                ->exists();
        $dataLama = [
            'nama_sampah' => $jenisSampah->nama_sampah,
            'satuan_massa' => $jenisSampah->satuan_massa,
            'tarif_jasa_pengelolaan' => $jenisSampah->tarif_jasa_pengelolaan
        ];
        DB::transaction(function () use ($jenisSampah, $dataLama, $pernahDigunakan) {
            $idJenisSampah = $jenisSampah->id_jenis_sampah;
            if ($pernahDigunakan) {
                $jenisSampah->delete();
                $keterangan = 'Menonaktifkan jenis sampah melalui soft delete karena sudah pernah digunakan.';
            } else {
                $jenisSampah->forceDelete();
                $keterangan = 'Menghapus permanen jenis sampah yang belum pernah digunakan.';
            }
            $this->catatLog(
                'delete',
                'jenis_sampah',
                $idJenisSampah,
                $dataLama,
                null,
                $keterangan
            );
        });
        return response()->json([
            'status' => true,
            'message' => $pernahDigunakan
                ? 'Jenis sampah berhasil dihapus dari daftar aktif.'
                : 'Jenis sampah berhasil dihapus permanen.',
            'data' => $this->formatTimestampsWib(new \stdClass())
        ], 200);
    }

    public function riwayatTarif($id) 
    { 
        $jenisSampah = JenisSampah::find($id); 
        if (!$jenisSampah) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Jenis sampah tidak ditemukan.', 
                'data' => null 
            ], 404); 
        } 

        $riwayat = LogAktivitas::where('entitas', 'jenis_sampah') 
            ->where('id_entitas', $id) 
            ->where('aksi', 'update') 
            ->with('admin') 
            ->orderBy('created_at', 'desc') 
            ->get() 
            ->map(function ($log) { 
                $dataLama = json_decode($log->data_lama, true); 
                $dataBaru = json_decode($log->data_baru, true); 
                return [ 
                    'id_log' => $log->id_log_aktivitas, 
                    'id_admin' => $log->id_admin, 
                    'nama_admin' => $log->admin ? $log->admin->nama : null, 
                    'tarif_lama' => $dataLama['tarif_jasa_pengelolaan'] ?? null, 
                    'tarif_baru' => $dataBaru['tarif_jasa_pengelolaan'] ?? null, 
                    'created_at' => $log->created_at, 
                ]; 
            }); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Riwayat perubahan tarif berhasil diambil.', 
            'data' => $this->formatTimestampsWib($riwayat)
        ], 200); 
    } 
}