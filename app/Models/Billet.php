<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Billet extends Model
{
    protected $fillable = [
        'user_id', 'evenement_id', 'qr_code',
        'prix', 'type_billet', 'statut', 'date_achat',
        'rangee', 'numero', 'zone',
        'montant_rembourse', 'date_annulation'
    ];

    public function participant()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evenement()
    {
        return $this->belongsTo(Evenement::class);
    }

    public function paiement()
    {
        return $this->hasOne(Paiement::class);
    }
}
