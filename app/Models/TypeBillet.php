<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TypeBillet extends Model
{
    protected $table = 'types_billets';

    protected $fillable = ['evenement_id', 'nom', 'prix', 'quantite'];

    protected $casts = [
        'prix'     => 'float',
        'quantite' => 'integer',
    ];

    public function evenement()
    {
        return $this->belongsTo(Evenement::class);
    }
}