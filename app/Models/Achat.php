<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Achat extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id', 'reference', 'montant', 'statut', 'methode'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}