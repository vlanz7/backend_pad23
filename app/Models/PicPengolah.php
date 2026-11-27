<?php

namespace App\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

class PicPengolah extends Model
{
    protected $table = 'pic_pengolah';
    protected $primaryKey = 'id_pic';
    protected $fillable = ['updated_by','nama','nomor_wa', 'status',];
    protected $casts = ['created_at'=>'datetime:Y-m-d H:i:s', 'updated_at'=>'datetime:Y-m-d H:i:s'];
    
    public function pengolahanSampah()
    {
        return $this->hasMany(PengolahanSampah::class, 'id_pic', 'id_pic');
    }
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'updated_by', 'id_admin');
    }
}
