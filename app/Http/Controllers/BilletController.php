<?php

namespace App\Http\Controllers;

use App\Models\Billet;
use App\Models\Evenement;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BilletController extends Controller
{
    // Un billet non payé libère sa place après ce délai
    private const DELAI_RESERVATION_MINUTES = 15;

    // Annulation d'un billet payé : impossible moins de X heures avant l'événement
    private const DELAI_ANNULATION_HEURES = 24;

    // Part remboursée lors de l'annulation d'un billet payé
    private const TAUX_REMBOURSEMENT = 0.5;

    // Nombre maximum de places par achat
    private const MAX_PLACES_PAR_ACHAT = 10;

    private const STATUTS_ACTIFS = ['en_attente', 'paye', 'confirme', 'utilise'];

    // Libère les réservations non payées trop anciennes (aucune tâche planifiée nécessaire)
    private function libererReservationsExpirees(): void
    {
        Billet::where('statut', 'en_attente')
            ->where('created_at', '<', now()->subMinutes(self::DELAI_RESERVATION_MINUTES))
            ->update(['statut' => 'annule', 'date_annulation' => now()]);
    }

    public function index(Request $request)
    {
        $this->libererReservationsExpirees();

        return response()->json(
            Billet::with('evenement')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->get()
        );
    }

    // Plan de salle d'un événement : configuration + places déjà prises
    public function places(Evenement $evenement)
    {
        $this->libererReservationsExpirees();

        $prises = Billet::where('evenement_id', $evenement->id)
            ->whereNotNull('rangee')
            ->whereIn('statut', self::STATUTS_ACTIFS)
            ->get(['rangee', 'numero']);

        return response()->json([
            'plan_actif'        => (bool) $evenement->plan_actif,
            'nb_rangees'        => $evenement->nb_rangees,
            'places_par_rangee' => $evenement->places_par_rangee,
            'nb_rangees_vip'    => $evenement->nb_rangees_vip,
            'prix_billet'       => $evenement->prix_billet,
            'prix_vip'          => $evenement->prix_vip,
            'places_prises'     => $prises,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'evenement_id'     => 'required|exists:evenements,id',
            'type_billet'      => 'required|string|max:50',
            'places'           => 'nullable|array|min:1|max:' . self::MAX_PLACES_PAR_ACHAT,
            'places.*.rangee'  => 'required_with:places|integer|min:1',
            'places.*.numero'  => 'required_with:places|integer|min:1',
        ]);

        $evenement = Evenement::findOrFail($request->evenement_id);

        if ($evenement->statut !== 'publie') {
            return response()->json([
                'message' => 'Cet événement n\'est pas ouvert à la réservation.'
            ], 400);
        }

        if ($evenement->date_fin && now()->greaterThan($evenement->date_fin)) {
            return response()->json([
                'message' => 'Cet événement est terminé.'
            ], 400);
        }

        $this->libererReservationsExpirees();

        $avecPlan = (bool) $evenement->plan_actif;
        $places = $request->input('places', []);

        if ($avecPlan) {
            if (empty($places)) {
                return response()->json([
                    'message' => 'Choisissez au moins une place sur le plan.'
                ], 422);
            }

            // Chaque place doit exister sur le plan et ne figurer qu'une fois
            $vues = [];
            foreach ($places as $p) {
                $cle = $p['rangee'] . '-' . $p['numero'];

                if ($p['rangee'] > $evenement->nb_rangees || $p['numero'] > $evenement->places_par_rangee) {
                    return response()->json(['message' => 'Place inexistante sur le plan.'], 422);
                }
                if (isset($vues[$cle])) {
                    return response()->json(['message' => 'Une même place est sélectionnée deux fois.'], 422);
                }
                $vues[$cle] = true;
            }
        }

        try {
            // Verrou + transaction : évite que deux réservations simultanées dépassent la capacité
            $resultat = DB::transaction(function () use ($request, $evenement, $avecPlan, $places) {
                Evenement::where('id', $evenement->id)->lockForUpdate()->first();

                $quantite = $avecPlan ? count($places) : 1;

                // Les billets en attente réservent aussi une place
                $placesPrises = Billet::where('evenement_id', $evenement->id)
                    ->whereIn('statut', self::STATUTS_ACTIFS)
                    ->count();

                if ($placesPrises + $quantite > $evenement->capacite) {
                    return 'complet';
                }

                if (! $avecPlan) {
                    return [Billet::create([
                        'user_id'      => $request->user()->id,
                        'evenement_id' => $evenement->id,
                        'qr_code'      => (string) Str::uuid(),
                        'prix'         => $evenement->prix_billet,
                        'type_billet'  => $request->type_billet,
                        'statut'       => 'en_attente',
                    ])];
                }

                $billets = [];

                foreach ($places as $p) {
                    $dejaPrise = Billet::where('evenement_id', $evenement->id)
                        ->where('rangee', $p['rangee'])
                        ->where('numero', $p['numero'])
                        ->whereIn('statut', self::STATUTS_ACTIFS)
                        ->exists();

                    if ($dejaPrise) {
                        return 'place_prise';
                    }

                    $vip = $p['rangee'] <= (int) $evenement->nb_rangees_vip;

                    $billets[] = Billet::create([
                        'user_id'      => $request->user()->id,
                        'evenement_id' => $evenement->id,
                        'qr_code'      => (string) Str::uuid(),
                        'prix'         => $vip ? $evenement->prix_vip : $evenement->prix_billet,
                        'type_billet'  => $vip ? 'vip' : 'standard',
                        'statut'       => 'en_attente',
                        'rangee'       => $p['rangee'],
                        'numero'       => $p['numero'],
                        'zone'         => $vip ? 'vip' : 'standard',
                    ]);
                }

                return $billets;
            });
        } catch (UniqueConstraintViolationException $e) {
            return response()->json([
                'message' => 'Une des places vient d\'être prise. Choisissez-en une autre.'
            ], 409);
        }

        if ($resultat === 'complet') {
            return response()->json(['message' => 'Plus de billets disponibles.'], 400);
        }

        if ($resultat === 'place_prise') {
            return response()->json([
                'message' => 'Une des places vient d\'être prise. Choisissez-en une autre.'
            ], 409);
        }

        // Événement sans plan : on renvoie le billet seul, comme avant
        if (! $avecPlan) {
            return response()->json($resultat[0], 201);
        }

        return response()->json(['billets' => $resultat], 201);
    }

    public function show(Request $request, Billet $billet)
    {
        if ($billet->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ce billet ne vous appartient pas.'], 403);
        }

        return response()->json($billet->load(['evenement', 'paiement']));
    }

    public function scanner(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! in_array($user->role, ['agent', 'organisateur', 'admin'])) {
            return response()->json([
                'message' => 'Accès réservé aux agents de contrôle.'
            ], 403);
        }

        $request->validate([
            'qr_code' => 'required|string',
        ]);

        $billet = Billet::with(['evenement', 'participant'])
            ->where('qr_code', trim($request->qr_code))
            ->first();

        if (! $billet) {
            return response()->json(['message' => 'Billet invalide : code inconnu.'], 404);
        }

        // Un organisateur ne contrôle que ses propres événements
        if ($user->role === 'organisateur' && $billet->evenement->user_id !== $user->id) {
            return response()->json([
                'message' => 'Ce billet concerne un autre organisateur.'
            ], 403);
        }

        // Mise à jour atomique : un billet ne peut pas être validé deux fois,
        // même si deux agents le scannent au même instant
        $valide = Billet::where('id', $billet->id)
            ->where('statut', 'confirme')
            ->update(['statut' => 'utilise']);

        $actuel = Billet::with(['evenement', 'participant'])->find($billet->id);

        if (! $valide) {
            $message = $actuel->statut === 'utilise'
                ? 'Billet déjà utilisé.'
                : 'Billet non valable (statut : ' . $actuel->statut . ').';

            return response()->json([
                'message' => $message,
                'billet'  => $actuel,
            ], 400);
        }

        return response()->json([
            'message' => 'Entrée validée.',
            'billet'  => $actuel,
        ]);
    }

    // Annulation : gratuite si le billet n'est pas payé, remboursement partiel sinon
    public function destroy(Request $request, Billet $billet)
    {
        if ($billet->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ce billet ne vous appartient pas.'], 403);
        }

        if ($billet->statut === 'utilise') {
            return response()->json(['message' => 'Ce billet a déjà été utilisé.'], 400);
        }

        if (! in_array($billet->statut, ['en_attente', 'paye', 'confirme'])) {
            return response()->json(['message' => 'Ce billet ne peut plus être annulé.'], 400);
        }

        $billet->load('evenement');
        $estPaye = in_array($billet->statut, ['paye', 'confirme']);

        if ($estPaye && $billet->evenement->date_debut) {
            $limite = Carbon::parse($billet->evenement->date_debut)
                ->subHours(self::DELAI_ANNULATION_HEURES);

            if (now()->greaterThan($limite)) {
                return response()->json([
                    'message' => 'Annulation impossible moins de ' . self::DELAI_ANNULATION_HEURES . ' h avant l\'événement.'
                ], 400);
            }
        }

        $rembourse = $estPaye ? round($billet->prix * self::TAUX_REMBOURSEMENT, 2) : null;

        $billet->update([
            'statut'            => 'annule',
            'montant_rembourse' => $rembourse,
            'date_annulation'   => now(),
        ]);

        return response()->json([
            'message'           => $estPaye
                ? 'Billet annulé. Remboursement de ' . $rembourse . ' FCFA (50 %).'
                : 'Réservation annulée.',
            'montant_rembourse' => $rembourse,
            'billet'            => $billet,
        ]);
    }
}
