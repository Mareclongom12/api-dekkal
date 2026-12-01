<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $fillable = ['libelle', 'description', 'icone'];

    public function evenements()
    {
        return $this->hasMany(Evenement::class);
    }


}
