<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class vacancy extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public function perusahaan()
    {
        return $this->belongsTo(User::class, 'perusahaan_id');
    }
    public function lamaran()
    {
        return $this->hasMany(lamaran::class);
    }

}
