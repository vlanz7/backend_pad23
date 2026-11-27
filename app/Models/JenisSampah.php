<?php

namespace App\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisSampah extends Model
{
    use SoftDeletes;
    
    protected $table = 'jenis_sampah';
    protected $primaryKey = 'id_jenis_sampah';
    protected $fillable = ['updated_by', 'nama_sampah', 'satuan_massa', 'tarif_jasa_pengelolaan',];
    protected $casts = ['tarif_jasa_pengelolaan' => 'decimal:2', 'created_at'=>'datetime:Y-m-d H:i:s', 'updated_at'=>'datetime:Y-m-d H:i:s'];

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'updated_by', 'id_admin');
    }

    public function detailPengumpulanSampah()
    {
        return $this->hasMany(DetailPengumpulanSampah::class, 'id_jenis_sampah', 'id_jenis_sampah');
    }

    public function komposisiOlahan()
    {
        return $this->hasMany(KomposisiOlahan::class, 'id_jenis_sampah', 'id_jenis_sampah');
    }
}
