<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Selot extends Model
{
    use HasFactory;
    protected $table = 'selot'; // Nama tabel

    protected $fillable = [
        'selot',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
