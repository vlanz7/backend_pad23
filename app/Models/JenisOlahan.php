<?php

namespace App\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisOlahan extends Model
{
    use SoftDeletes;
    
    protected $table = 'jenis_olahan';
    protected $primaryKey = 'id_jenis_olahan';
    protected $fillable = ['updated_by', 'nama_olahan', 'tarif_nilai_olahan', 'deskripsi','satuan_massa',];
    protected $casts = ['created_at'=>'datetime:Y-m-d H:i:s', 'updated_at'=>'datetime:Y-m-d H:i:s'];
    
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'updated_by', 'id_admin');
    }

    public function komposisiOlahan()
    {
        return $this->hasMany(KomposisiOlahan::class, 'id_jenis_olahan', 'id_jenis_olahan');
    }

    public function pengolahanSampah()
    {
        return $this->hasMany(PengolahanSampah::class, 'id_jenis_olahan', 'id_jenis_olahan');
    }
}
