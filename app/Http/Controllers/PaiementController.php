<?php

namespace App\Http\Controllers;

use App\Mail\BilletConfirme;
use App\Models\Billet;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PaiementController extends Controller
{
    // Paiement simulé : à remplacer par les appels réels aux APIs Wave / Orange Money
    public function payer(Request $request, Billet $billet)
    {
        if ($billet->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ce billet ne vous appartient pas.'], 403);
        }

        $request->validate([
            'methode' => 'required|in:wave,orange_money',
        ]);

        if ($billet->statut !== 'en_attente') {
            return response()->json(['message' => 'Ce billet ne peut plus être payé.'], 400);
        }

        $paiement = DB::transaction(function () use ($request, $billet) {
            $paiement = Paiement::create([
                'billet_id'     => $billet->id,
                'montant'       => $billet->prix,
                'methode'       => $request->methode,
                'statut'        => 'confirme',
                'reference'     => strtoupper($request->methode) . '-' . Str::upper(Str::random(10)),
                'date_paiement' => now(),
            ]);

            $billet->update([
                'statut'     => 'confirme',
                'date_achat' => now(),
            ]);

            return $paiement;
        });

        $billet = $billet->fresh(['evenement', 'participant']);

        // Un échec d'email ne doit pas annuler un paiement déjà confirmé
        $emailEnvoye = true;
        try {
            Mail::to($billet->participant->email)->send(new BilletConfirme($billet, $paiement));
        } catch (\Throwable $e) {
            report($e);
            $emailEnvoye = false;
        }

        return response()->json([
            'message'      => 'Paiement confirmé (simulation).',
            'paiement'     => $paiement,
            'billet'       => $billet,
            'email_envoye' => $emailEnvoye,
        ]);
    }
}
