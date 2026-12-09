<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DechargeEcheance extends Model
{
    protected $fillable = ['decharge_id', 'date_echeance', 'montant', 'ordre'];

    protected function casts(): array
    {
        return [
            'date_echeance' => 'date',
            'montant' => 'decimal:2',
        ];
    }
}