<?php

namespace App\Http\Controllers;

use App\Models\Evenement;
use Illuminate\Http\Request;

class OrganisateurController extends Controller
{
    private const STATUTS_VENDUS = ['paye', 'confirme', 'utilise'];

    // Statistiques de tous les événements de l'organisateur connecté
    public function statistiques(Request $request)
    {
        $user = $request->user();

        if (! in_array($user->role, ['organisateur', 'admin'])) {
            return response()->json(['message' => 'Accès réservé aux organisateurs.'], 403);
        }

        $evenements = Evenement::with('categorie')
            ->where('user_id', $user->id)
            ->withCount([
                'billets as billets_vendus'     => fn ($q) => $q->whereIn('statut', self::STATUTS_VENDUS),
                'billets as billets_en_attente' => fn ($q) => $q->where('statut', 'en_attente'),
                'billets as billets_utilises'   => fn ($q) => $q->where('statut', 'utilise'),
            ])
            ->withSum(['billets as revenus' => fn ($q) => $q->whereIn('statut', self::STATUTS_VENDUS)], 'prix')
            ->orderByDesc('date_debut')
            ->get()
            ->map(function ($evenement) {
                $evenement->revenus = (float) ($evenement->revenus ?? 0);
                $evenement->taux_remplissage = $evenement->capacite > 0
                    ? round($evenement->billets_vendus / $evenement->capacite * 100, 1)
                    : 0;

                return $evenement;
            });

        return response()->json([
            'totaux' => [
                'evenements'         => $evenements->count(),
                'billets_vendus'     => $evenements->sum('billets_vendus'),
                'billets_en_attente' => $evenements->sum('billets_en_attente'),
                'revenus'            => $evenements->sum('revenus'),
            ],
            'evenements' => $evenements->values(),
        ]);
    }

    // Participants (acheteurs de billets) d'un événement
    public function participants(Request $request, Evenement $evenement)
    {
        $user = $request->user();

        if ($evenement->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Cet événement ne vous appartient pas.'], 403);
        }

        $participants = $evenement->billets()
            ->with('participant:id,name,email')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($billet) => [
                'billet_id'   => $billet->id,
                'nom'         => $billet->participant?->name,
                'email'       => $billet->participant?->email,
                'type_billet' => $billet->type_billet,
                'statut'      => $billet->statut,
                'date_achat'  => $billet->date_achat,
            ]);

        return response()->json([
            'evenement'    => $evenement->titre,
            'participants' => $participants,
        ]);
    }
}
