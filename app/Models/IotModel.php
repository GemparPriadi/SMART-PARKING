<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IotModel extends Model
{
    use HasFactory;

    // Nama tabel (karena tidak pakai default plural)
    protected $table = 'iot_model';

    // Kolom yang bisa diisi
    protected $fillable = [
        'name',
        'status',
    ];

    // Cast status ke boolean
    protected $casts = [
        'status' => 'boolean',
    ];
}
