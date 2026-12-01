<?php

namespace App\Mail;

use App\Models\Billet;
use App\Models\Paiement;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BilletConfirme extends Mailable
{
    public string $qrPng;

    public function __construct(public Billet $billet, public Paiement $paiement)
    {
        $this->qrPng = (new Builder(
            writer: new PngWriter(),
            data: $billet->qr_code,
            size: 300,
            margin: 10,
        ))->build()->getString();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre billet Dëkkal : ' . $this->billet->evenement->titre,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.billet',
        );
    }
}
