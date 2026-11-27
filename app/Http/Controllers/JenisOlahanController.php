<?php 

namespace App\Http\Controllers; 

use App\Models\JenisOlahan; 
use App\Models\LogAktivitas;
use App\Models\KomposisiOlahan; 
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use DateTimeInterface;

class JenisOlahanController extends Controller 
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
        $jenisOlahan = JenisOlahan::orderBy('id_jenis_olahan', 'asc')->paginate($limit, ['*'], 'page', $request->query('page', 1)); 
        $jenisOlahan->setCollection($jenisOlahan->getCollection()->map(fn ($item) => $item->except(['updated_by']))); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Daftar jenis olahan berhasil diambil.', 
            'data' => $this->formatTimestampsWib($jenisOlahan)
        ], 200); 
    } 

    public function store(Request $request) 
    { 
        $validator = Validator::make($request->all(), [ 
            'nama_olahan' => 'required|string|max:255', 
            'tarif_nilai_olahan' => 'required|numeric|min:0', 
            'deskripsi' => 'nullable|string', 
            'satuan_massa' => 'required|string|max:255', 
        ]); 
        if ($validator->fails()) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Data yang diberikan tidak valid.', 
                'errors' => $validator->errors() 
            ], 422); 
        } 
        $jenisOlahan = DB::transaction(function () use ($request) { 
            $jenisOlahan = JenisOlahan::create([ 
                'updated_by' => $request->user()->id_admin,
                'nama_olahan' => $request->nama_olahan, 
                'tarif_nilai_olahan' => $request->tarif_nilai_olahan, 
                'deskripsi' => $request->deskripsi, 
                'satuan_massa' => $request->satuan_massa, 
            ]); 
            $dataBaru = [
                'nama_olahan' => $jenisOlahan->nama_olahan,
                'tarif_nilai_olahan' => $jenisOlahan->tarif_nilai_olahan,
                'deskripsi' => $jenisOlahan->deskripsi,
                'satuan_massa' => $jenisOlahan->satuan_massa,
            ];
            $this->catatLog(
                'create',
                'jenis_olahan',
                $jenisOlahan->id_jenis_olahan,
                null,
                $dataBaru,
                'Menambahkan jenis olahan baru.'
            );
            return $jenisOlahan; 
        }); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Jenis olahan berhasil ditambahkan.', 
            'data' => $this->formatTimestampsWib($jenisOlahan->except(['updated_by']))
        ], 201); 
    } 

    public function update(Request $request, $id) 
    { 
        $jenisOlahan = JenisOlahan::find($id); 
        if (!$jenisOlahan) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Jenis olahan tidak ditemukan.', 
                'data' => null 
            ], 404); 
        } 
        $validator = Validator::make($request->all(), [ 
            'nama_olahan' => 'required|string|max:255', 
            'tarif_nilai_olahan' => 'required|numeric|min:0', 
            'deskripsi' => 'nullable|string', 
            'satuan_massa' => 'required|string|max:255', 
        ]); 
        if ($validator->fails()) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Data yang diberikan tidak valid.', 
                'errors' => $validator->errors() 
            ], 422); 
        } 

        $dataLama = [ 
            'nama_olahan' => $jenisOlahan->nama_olahan, 
            'tarif_nilai_olahan' => $jenisOlahan->tarif_nilai_olahan, 
            'deskripsi' => $jenisOlahan->deskripsi, 
            'satuan_massa' => $jenisOlahan->satuan_massa 
        ]; 
        $dataBaru = [ 
            'nama_olahan' => $request->nama_olahan, 
            'tarif_nilai_olahan' => $request->tarif_nilai_olahan, 
            'deskripsi' => $request->deskripsi, 
            'satuan_massa' => $request->satuan_massa 
        ]; 

        DB::transaction(function () use ($jenisOlahan, $dataLama, $dataBaru, $request) { 
            $jenisOlahan->update([ 
                'updated_by' =>  $request->user()->id_admin,
                'nama_olahan' => $dataBaru['nama_olahan'], 
                'tarif_nilai_olahan' => $dataBaru['tarif_nilai_olahan'], 
                'deskripsi' => $dataBaru['deskripsi'], 
                'satuan_massa' => $dataBaru['satuan_massa'], 
            ]); 
            if ($dataLama != $dataBaru) { 
                $this->catatLog(
                    'update',
                    'jenis_olahan',
                    $jenisOlahan->id_jenis_olahan,
                    $dataLama,
                    $dataBaru,
                    'Memperbarui data jenis olahan.'
                ); 
            } 
        }); 
        $jenisOlahan->refresh(); 
        return response()->json([ 
            'status' => true, 
            'message' => 'Jenis olahan berhasil diperbarui.', 
            'data' => $this->formatTimestampsWib($jenisOlahan->except(['updated_by']))
        ], 200); 
    } 

    public function destroy($id)
    {
        $jenisOlahan = JenisOlahan::find($id);
        if (!$jenisOlahan) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis olahan tidak ditemukan.',
                'data' => null
            ], 404);
        }
        // Cek apakah masih digunakan dalam batch yang berjalan
        $sedangDigunakan = $jenisOlahan->pengolahanSampah()
            ->where('status', 'Sedang Diolah')
            ->exists();
        if ($sedangDigunakan) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis olahan sedang digunakan dalam proses pengolahan yang belum selesai. Selesaikan proses tersebut terlebih dahulu sebelum menghapus data.',
                'data' => null
            ], 409);
        }
        // Cek apakah pernah direferensikan
        $pernahDigunakan = $jenisOlahan->komposisiOlahan()->exists()
            || $jenisOlahan->pengolahanSampah()->exists();
        $dataLama = [
            'nama_olahan' => $jenisOlahan->nama_olahan,
            'tarif_nilai_olahan' => $jenisOlahan->tarif_nilai_olahan,
            'deskripsi' => $jenisOlahan->deskripsi,
            'satuan_massa' => $jenisOlahan->satuan_massa,
        ];
        DB::transaction(function () use (
            $jenisOlahan,
            $dataLama,
            $pernahDigunakan
        ) {
            $idJenisOlahan = $jenisOlahan->id_jenis_olahan;
            if ($pernahDigunakan) {
                // Soft delete karena sudah memiliki referensi
                $jenisOlahan->delete();
                $keterangan = 'Menonaktifkan jenis olahan melalui soft delete karena sudah pernah digunakan.';
            } else {
                // Hard delete karena belum pernah direferensikan
                $jenisOlahan->forceDelete();
                $keterangan = 'Menghapus permanen jenis olahan yang belum pernah digunakan.';
            }
            $this->catatLog(
                'delete',
                'jenis_olahan',
                $idJenisOlahan,
                $dataLama,
                null,
                $keterangan
            );
        });
        return response()->json([
            'status' => true,
            'message' => $pernahDigunakan
                ? 'Jenis olahan berhasil dihapus dari daftar aktif.'
                : 'Jenis olahan berhasil dihapus permanen.',
            'data' => $this->formatTimestampsWib(new \stdClass())
        ], 200);
    }

    public function indexKomposisi($id)
    {
        $jenisOlahan = JenisOlahan::find($id);
        if (!$jenisOlahan) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis olahan tidak ditemukan.',
                'data' => null
            ], 404);
        }
        $komposisi = KomposisiOlahan::where('id_jenis_olahan', $id)
            ->with('jenisSampah')
            ->get();
        return response()->json([
            'status' => true,
            'message' => 'Komposisi jenis olahan berhasil diambil.',
            'data' => $this->formatTimestampsWib($komposisi)
        ], 200);
    }

    public function storeKomposisi(Request $request, $id)
    {
        $jenisOlahan = JenisOlahan::find($id);
        if (!$jenisOlahan) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis olahan tidak ditemukan.',
                'data' => null
            ], 404);
        }
        $validator = Validator::make($request->all(), [
            'id_jenis_sampah' => 'required|exists:jenis_sampah,id_jenis_sampah',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Data yang diberikan tidak valid.',
                'errors' => $validator->errors()
            ], 422);
        }

        $komposisiSudahAda = KomposisiOlahan::where('id_jenis_olahan', $id)
            ->where('id_jenis_sampah', $request->id_jenis_sampah)
            ->exists();
        if ($komposisiSudahAda) {
            return response()->json([
                'status' => false,
                'message' => 'Jenis sampah tersebut sudah menjadi komposisi pada jenis olahan ini.',
                'data' => null
            ], 422);
        }
        $komposisi = DB::transaction(function () use ($request, $jenisOlahan) {
            $komposisi = KomposisiOlahan::create([
                'id_jenis_sampah' => $request->id_jenis_sampah,
                'id_jenis_olahan' => $jenisOlahan->id_jenis_olahan,
            ]);
            $dataBaru = [
                'id_jenis_olahan' => $komposisi->id_jenis_olahan,
                'id_jenis_sampah' => $komposisi->id_jenis_sampah
            ];
            $this->catatLog(
                'create',
                'komposisi_olahan',
                $komposisi->id_komposisi,
                null,
                $dataBaru,
                'Menambahkan jenis sampah sebagai komposisi jenis olahan.'
            );
            return $komposisi;
        });
        $komposisi->load('jenisSampah');
        return response()->json([
            'status' => true,
            'message' => 'Komposisi jenis olahan berhasil ditambahkan.',
            'data' => $this->formatTimestampsWib($komposisi)
        ], 201);
    }

    public function destroyKomposisi($id, $id_komposisi) 
    { 
        $jenisOlahan = JenisOlahan::find($id); 
        if (!$jenisOlahan) { 
            return response()->json([ 
                'status' => false, 
                'message' => 'Jenis olahan tidak ditemukan.', 
                'data' => null 
            ], 404); 
        } 
        $komposisi = KomposisiOlahan::where('id_komposisi', $id_komposisi)
        ->where('id_jenis_olahan', $id)
        ->first();
        if (!$komposisi) {
            return response()->json([
                'status' => false,
                'message' => 'Komposisi tidak ditemukan pada jenis olahan tersebut.',
                'data' => null
            ], 404);
        }
        $dataLama = [
            'id_jenis_olahan' => $komposisi->id_jenis_olahan,
            'id_jenis_sampah' => $komposisi->id_jenis_sampah
        ];
        DB::transaction(function () use ($komposisi, $dataLama) {
            $idKomposisi = $komposisi->id_komposisi;
            $komposisi->delete();
            $this->catatLog(
                'delete',
                'komposisi_olahan',
                $idKomposisi,
                $dataLama,
                null,
                'Menghapus komposisi jenis olahan.'
            );
        });
        return response()->json([ 
            'status' => true, 
            'message' => 'Komposisi jenis olahan berhasil dihapus.', 
            'data' => $this->formatTimestampsWib(new \stdClass())
        ], 200); 
    }
}