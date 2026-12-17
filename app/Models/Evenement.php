<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Evenement extends Model
{
    protected $fillable = [
        'user_id', 'categorie_id', 'titre', 'description',
        'date_debut', 'date_fin', 'lieu', 'capacite',
        'prix_billet', 'affiche', 'statut',
        'plan_actif', 'nb_rangees', 'places_par_rangee',
        'nb_rangees_vip', 'prix_vip'
    ];

    protected $casts = [
        'plan_actif' => 'boolean',
    ];

    protected $appends = ['affiche_url'];

    // Adresse complète de l'affiche (null s'il n'y en a pas)
    protected function afficheUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->affiche ? asset($this->affiche) : null
        );
    }

    public function organisateur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class);
    }

    public function billets()
    {
        return $this->hasMany(Billet::class);
    }

    public function typesBillets()
    {
        return $this->hasMany(TypeBillet::class)->orderBy('prix')->orderBy('id');
    }
}
