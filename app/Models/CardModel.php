<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CardModel extends Model
{
    use HasFactory;

    // Nama tabel (kalau tidak mengikuti default plural)
    protected $table = 'card_model';

    // Kolom yang boleh diisi
    protected $fillable = [
        'uid',
        'disable',
        'email',
        'name',
    ];

    // Cast agar disable langsung jadi boolean
    protected $casts = [
        'disable' => 'boolean',
    ];
}
