<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Evenement;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $organisateur = User::firstOrCreate(
            ['email' => 'organisateur@dekkal.com'],
            [
                'name'     => 'Organisateur Test',
                'password' => 'password123',
                'role'     => 'organisateur',
            ]
        );

        $categories = [];
        foreach ([
                     ['libelle' => 'Sport',      'description' => 'Événements sportifs',      'icone' => '⚽'],
                     ['libelle' => 'Culture',    'description' => 'Événements culturels',     'icone' => '🎭'],
                     ['libelle' => 'Musique',    'description' => 'Concerts et festivals',    'icone' => '🎵'],
                     ['libelle' => 'Conférence', 'description' => 'Conférences et séminaires', 'icone' => '🎤'],
                 ] as $cat) {
            $categories[$cat['libelle']] = Categorie::firstOrCreate(
                ['libelle' => $cat['libelle']],
                $cat
            );
        }

        if (Evenement::count() === 0) {
            $evenements = [
                [
                    'categorie' => 'Sport',
                    'titre' => 'Match de football Dakar',
                    'description' => 'Grand match de football au stade Léopold Sédar Senghor.',
                    'date_debut' => '2026-12-12 16:00:00',
                    'date_fin' => '2026-12-12 18:00:00',
                    'lieu' => 'Stade Léopold Sédar Senghor, Dakar',
                    'capacite' => 500,
                    'prix_billet' => 2000,
                ],
                [
                    'categorie' => 'Musique',
                    'titre' => 'Soirée Mbalax',
                    'description' => 'Une soirée de musique sénégalaise en direct.',
                    'date_debut' => '2026-12-20 20:00:00',
                    'date_fin' => '2026-12-20 23:30:00',
                    'lieu' => 'Grand Théâtre, Dakar',
                    'capacite' => 800,
                    'prix_billet' => 5000,
                ],
                [
                    'categorie' => 'Conférence',
                    'titre' => 'Numérique et entrepreneuriat',
                    'description' => 'Conférence sur le numérique et la création d\'entreprise.',
                    'date_debut' => '2026-11-28 09:00:00',
                    'date_fin' => '2026-11-28 17:00:00',
                    'lieu' => 'CICAD, Diamniadio',
                    'capacite' => 300,
                    'prix_billet' => 0,
                ],
                [
                    'categorie' => 'Culture',
                    'titre' => 'Festival des arts de rue',
                    'description' => 'Danse, théâtre et expositions en plein air.',
                    'date_debut' => '2027-01-15 15:00:00',
                    'date_fin' => '2027-01-15 22:00:00',
                    'lieu' => 'Place de l\'Indépendance, Dakar',
                    'capacite' => 1000,
                    'prix_billet' => 1000,
                ],
            ];

            foreach ($evenements as $ev) {
                Evenement::create([
                    'user_id'      => $organisateur->id,
                    'categorie_id' => $categories[$ev['categorie']]->id,
                    'titre'        => $ev['titre'],
                    'description'  => $ev['description'],
                    'date_debut'   => $ev['date_debut'],
                    'date_fin'     => $ev['date_fin'],
                    'lieu'         => $ev['lieu'],
                    'capacite'     => $ev['capacite'],
                    'prix_billet'  => $ev['prix_billet'],
                    'statut'       => 'publie',
                ]);
            }
        }
    }
}
