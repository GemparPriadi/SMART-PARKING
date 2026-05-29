<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gerbang extends Model
{
    use HasFactory;

    protected $table = 'gerbang'; // Nama tabel

    protected $fillable = [
        'uid',
        'gerbang',
    ];

    protected $casts = [
        'gerbang' => 'boolean',
    ];
}
