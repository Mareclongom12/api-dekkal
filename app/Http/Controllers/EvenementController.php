<?php

namespace App\Http\Controllers;

use App\Models\Evenement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EvenementController extends Controller
{
    private const STATUTS_VENDUS = ['paye', 'confirme', 'utilise'];
    private const STATUTS = ['brouillon', 'publie', 'termine', 'annule'];

    private function peutGerer(Request $request, Evenement $evenement): bool
    {
        $user = $request->user();

        return $evenement->user_id === $user->id || $user->role === 'admin';
    }

    // Enregistre l'affiche dans public/affiches et renvoie son chemin
    private function enregistrerAffiche(Request $request): ?string
    {
        if (! $request->hasFile('affiche')) {
            return null;
        }

        $fichier = $request->file('affiche');
        $nom = Str::uuid() . '.' . $fichier->extension();
        $fichier->move(public_path('affiches'), $nom);

        return 'affiches/' . $nom;
    }

    private function supprimerAffiche(?string $chemin): void
    {
        if ($chemin && str_starts_with($chemin, 'affiches/')) {
            File::delete(public_path($chemin));
        }
    }

    // Liste des événements, avec recherche, filtres et tri
    public function index(Request $request)
    {
        $filtres = $request->validate([
            'q'            => 'nullable|string|max:100',
            'categorie_id' => 'nullable|integer|exists:categories,id',
            'prix'         => 'nullable|in:gratuit,payant',
            'periode'      => 'nullable|in:a_venir,semaine,mois,passes',
            'tri'          => 'nullable|in:date,prix_asc,prix_desc',
        ]);

        $requete = Evenement::with(['organisateur:id,name', 'categorie']);

        // Recherche par mot-clé (insensible à la casse, compatible MySQL et PostgreSQL)
        if (! empty($filtres['q'])) {
            $motif = '%' . mb_strtolower(trim($filtres['q'])) . '%';

            $requete->where(function ($q) use ($motif) {
                $q->whereRaw('LOWER(titre) LIKE ?', [$motif])
                    ->orWhereRaw('LOWER(lieu) LIKE ?', [$motif])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$motif]);
            });
        }

        if (! empty($filtres['categorie_id'])) {
            $requete->where('categorie_id', $filtres['categorie_id']);
        }

        if (($filtres['prix'] ?? null) === 'gratuit') {
            $requete->where('prix_billet', 0);
        } elseif (($filtres['prix'] ?? null) === 'payant') {
            $requete->where('prix_billet', '>', 0);
        }

        $maintenant = now();

        match ($filtres['periode'] ?? null) {
            'a_venir' => $requete->where('date_fin', '>=', $maintenant),
            'semaine' => $requete->where('date_fin', '>=', $maintenant)
                ->where('date_debut', '<=', $maintenant->copy()->addDays(7)),
            'mois'    => $requete->where('date_fin', '>=', $maintenant)
                ->where('date_debut', '<=', $maintenant->copy()->endOfMonth()),
            'passes'  => $requete->where('date_fin', '<', $maintenant),
            default   => null,
        };

        match ($filtres['tri'] ?? 'date') {
            'prix_asc'  => $requete->orderBy('prix_billet')->orderBy('date_debut'),
            'prix_desc' => $requete->orderByDesc('prix_billet')->orderBy('date_debut'),
            default     => $requete->orderBy('date_debut'),
        };

        return response()->json($requete->get());
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if (! in_array($user->role, ['organisateur', 'admin'])) {
            return response()->json(['message' => 'Seuls les organisateurs peuvent créer un événement.'], 403);
        }

        $donnees = $request->validate([
            'categorie_id' => 'required|exists:categories,id',
            'titre'        => 'required|string|max:255',
            'description'  => 'nullable|string',
            'date_debut'   => 'required|date',
            'date_fin'     => 'required|date|after:date_debut',
            'lieu'         => 'required|string|max:255',
            'capacite'     => 'required|integer|min:1',
            'prix_billet'  => 'required|numeric|min:0',
            'statut'       => 'nullable|in:' . implode(',', self::STATUTS),
            'affiche'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        unset($donnees['affiche']);

        $evenement = Evenement::create([
            ...$donnees,
            'user_id' => $user->id,
            'statut'  => $donnees['statut'] ?? 'brouillon',
            'affiche' => $this->enregistrerAffiche($request),
        ]);

        return response()->json($evenement, 201);
    }

    public function show(Evenement $evenement)
    {
        // Les billets (et leurs QR codes) ne sont jamais exposés publiquement
        $evenement->load(['organisateur:id,name', 'categorie']);
        $evenement->loadCount([
            'billets as billets_vendus' => fn ($q) => $q->whereIn('statut', self::STATUTS_VENDUS),
        ]);

        return response()->json($evenement);
    }

    public function update(Request $request, Evenement $evenement)
    {
        if (! $this->peutGerer($request, $evenement)) {
            return response()->json(['message' => 'Cet événement ne vous appartient pas.'], 403);
        }

        $donnees = $request->validate([
            'categorie_id' => 'sometimes|exists:categories,id',
            'titre'        => 'sometimes|string|max:255',
            'description'  => 'nullable|string',
            'date_debut'   => 'sometimes|date',
            'date_fin'     => 'sometimes|date',
            'lieu'         => 'sometimes|string|max:255',
            'capacite'     => 'sometimes|integer|min:1',
            'prix_billet'  => 'sometimes|numeric|min:0',
            'statut'       => 'sometimes|in:' . implode(',', self::STATUTS),
            'affiche'      => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        unset($donnees['affiche']);

        $debut = Carbon::parse($donnees['date_debut'] ?? $evenement->date_debut);
        $fin   = Carbon::parse($donnees['date_fin'] ?? $evenement->date_fin);

        if ($fin->lte($debut)) {
            throw ValidationException::withMessages([
                'date_fin' => 'La date de fin doit être après la date de début.',
            ]);
        }

        if (isset($donnees['capacite'])) {
            $vendus = $evenement->billets()->whereIn('statut', self::STATUTS_VENDUS)->count();

            if ($donnees['capacite'] < $vendus) {
                throw ValidationException::withMessages([
                    'capacite' => "La capacité ne peut pas être inférieure aux $vendus billets déjà vendus.",
                ]);
            }
        }

        $nouvelleAffiche = $this->enregistrerAffiche($request);
        if ($nouvelleAffiche) {
            $this->supprimerAffiche($evenement->affiche);
            $donnees['affiche'] = $nouvelleAffiche;
        }

        $evenement->update($donnees);

        return response()->json($evenement->fresh(['categorie']));
    }

    public function destroy(Request $request, Evenement $evenement)
    {
        if (! $this->peutGerer($request, $evenement)) {
            return response()->json(['message' => 'Cet événement ne vous appartient pas.'], 403);
        }

        $vendus = $evenement->billets()->whereIn('statut', self::STATUTS_VENDUS)->count();

        if ($vendus > 0) {
            return response()->json([
                'message' => "Suppression impossible : $vendus billet(s) déjà vendu(s). Passez plutôt l'événement au statut « annulé ».",
            ], 409);
        }

        $this->supprimerAffiche($evenement->affiche);
        $evenement->delete();

        return response()->json(['message' => 'Événement supprimé.']);
    }
}
