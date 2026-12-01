<?php

namespace App\Http\Controllers;

use App\Models\Billet;
use App\Models\Evenement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BilletController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            Billet::with('evenement')
                ->where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->get()
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'evenement_id' => 'required|exists:evenements,id',
            'type_billet'  => 'required|string|max:50',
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

        // Verrou + transaction : évite que deux réservations simultanées dépassent la capacité
        $billet = DB::transaction(function () use ($request, $evenement) {
            Evenement::where('id', $evenement->id)->lockForUpdate()->first();

            // Les billets en attente réservent aussi une place
            $placesPrises = Billet::where('evenement_id', $evenement->id)
                ->whereIn('statut', ['en_attente', 'paye', 'confirme', 'utilise'])
                ->count();

            if ($placesPrises >= $evenement->capacite) {
                return null;
            }

            return Billet::create([
                'user_id'      => $request->user()->id,
                'evenement_id' => $evenement->id,
                'qr_code'      => (string) Str::uuid(),
                'prix'         => $evenement->prix_billet,
                'type_billet'  => $request->type_billet,
                'statut'       => 'en_attente',
            ]);
        });

        if (! $billet) {
            return response()->json(['message' => 'Plus de billets disponibles.'], 400);
        }

        return response()->json($billet, 201);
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

    public function destroy(Request $request, Billet $billet)
    {
        if ($billet->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ce billet ne vous appartient pas.'], 403);
        }

        if ($billet->statut !== 'en_attente') {
            return response()->json([
                'message' => 'Seul un billet en attente peut être annulé.'
            ], 400);
        }

        $billet->update(['statut' => 'annule']);

        return response()->json(['message' => 'Billet annulé.']);
    }
}
