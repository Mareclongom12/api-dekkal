<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $fillable = [
        'billet_id', 'montant', 'methode',
        'statut', 'reference', 'date_paiement'
    ];

    public function billet()
    {
        return $this->belongsTo(Billet::class);
    }
}
