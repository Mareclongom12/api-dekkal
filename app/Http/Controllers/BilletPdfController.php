<?php

namespace App\Http\Controllers;

use App\Models\Billet;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;

class BilletPdfController extends Controller
{
    private const STATUTS_VALIDES = ['paye', 'confirme', 'utilise'];

    // Télécharge le billet de l'utilisateur connecté au format PDF
    public function telecharger(Request $request, Billet $billet)
    {
        $user = $request->user();
        $billet->load(['evenement.categorie', 'participant']);

        if ($billet->participant?->id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Ce billet ne vous appartient pas.'], 403);
        }

        if (! in_array($billet->statut, self::STATUTS_VALIDES)) {
            return response()->json([
                'message' => 'Le billet doit être payé avant de pouvoir être téléchargé.',
            ], 409);
        }

        $qr = (new Builder(
            writer: new PngWriter(),
            data: (string) $billet->qr_code,
            size: 300,
            margin: 10
        ))->build()->getDataUri();

        $pdf = Pdf::loadView('pdf.billet', [
            'billet'      => $billet,
            'evenement'   => $billet->evenement,
            'participant' => $billet->participant,
            'qr'          => $qr,
        ])->setPaper('a4');

        return $pdf->download('billet-dekkal-' . $billet->id . '.pdf');
    }
}