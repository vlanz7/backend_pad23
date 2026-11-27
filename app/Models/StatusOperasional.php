<?php

namespace App\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

class StatusOperasional extends Model
{
    protected $table = 'status_operasional';
    protected $primaryKey = 'id_status_operasional';
    protected $fillable = ['status', 'updated_by',];
    protected $casts = ['created_at'=>'datetime:Y-m-d H:i:s', 'updated_at'=>'datetime:Y-m-d H:i:s'];
    
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'updated_by', 'id_admin');
    }
}
