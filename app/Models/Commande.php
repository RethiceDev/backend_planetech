<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    use HasFactory;

    protected $table = 'commandes';

    protected $fillable = [
        'reference',
        'type_client',
        'nom',
        'quartier',
        'raison_sociale',
        'telephone',
        'whatsapp',
        'total',
        'statut',
        'numero_bc',
        'date_bc',
        'observation_bc',
        'reference_facture',
        'delai_paiement',
    ];

    public function livraisons()
    {
        return $this->hasMany(Livraison::class, 'commande_id');
    }

    protected $casts = [
        'total' => 'decimal:2',
        'date_bc' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(
            CommandeItem::class,
            'commande_id'
        );
    }
}