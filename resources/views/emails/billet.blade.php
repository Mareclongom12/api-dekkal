@php
    $evenement = $billet->evenement;
    $methodes = ['wave' => 'Wave', 'orange_money' => 'Orange Money', 'carte' => 'Carte bancaire'];
    $methode = $methodes[$paiement->methode] ?? $paiement->methode;
    $dateEvenement = \Carbon\Carbon::parse($evenement->date_debut)->locale('fr')->translatedFormat('l j F Y');
    $heureEvenement = \Carbon\Carbon::parse($evenement->date_debut)->format('H\hi');
    $datePaiement = \Carbon\Carbon::parse($paiement->date_paiement)->locale('fr')->translatedFormat('j F Y à H\hi');
    $prix = $billet->prix > 0 ? number_format($billet->prix, 0, ',', ' ') . ' FCFA' : 'Gratuit';
    $numero = str_pad($billet->id, 6, '0', STR_PAD_LEFT);
@endphp
    <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Votre billet Dëkkal</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f4f6; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">

<!-- Texte d'aperçu affiché dans la boîte de réception -->
<div style="display:none; max-height:0; overflow:hidden; opacity:0; font-size:1px; line-height:1px;">
    Votre billet pour {{ $evenement->titre }} est confirmé. Présentez le QR code à l'entrée.
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6; padding:24px 12px;">
    <tr><td align="center">

            <table role="presentation" width="600" cellpadding="0" cellspacing="0"
                   style="width:100%; max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden;">

                <!-- En-tête -->
                <tr>
                    <td bgcolor="#ea580c" style="background-color:#ea580c; padding:28px 32px;">
                        <div style="font-size:30px; font-weight:bold; color:#ffffff; letter-spacing:0.5px;">Dëkkal</div>
                        <div style="font-size:14px; color:#ffedd5; margin-top:4px;">Votre billet est confirmé ✔</div>
                    </td>
                </tr>

                <!-- Message d'accueil -->
                <tr>
                    <td style="padding:28px 32px 8px;">
                        <p style="margin:0 0 12px; font-size:16px;">Bonjour <strong>{{ $billet->participant->name }}</strong>,</p>
                        <p style="margin:0; font-size:15px; line-height:22px; color:#4b5563;">
                            Votre paiement a bien été reçu. Voici votre billet : présentez le QR code ci-dessous à l'entrée de l'événement.
                        </p>
                    </td>
                </tr>

                <!-- Détails de l'événement -->
                <tr>
                    <td style="padding:20px 32px 8px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                               style="border:1px solid #fed7aa; border-radius:12px; background-color:#fff7ed;">
                            <tr>
                                <td style="padding:20px 22px;">
                                    <div style="font-size:12px; font-weight:bold; color:#ea580c; text-transform:uppercase; letter-spacing:1px;">Événement</div>
                                    <div style="font-size:22px; font-weight:bold; color:#111827; margin:6px 0 16px;">{{ $evenement->titre }}</div>

                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td width="110" style="padding:5px 0; font-size:13px; color:#6b7280;">📅 Date</td>
                                            <td style="padding:5px 0; font-size:14px; font-weight:bold; color:#111827;">{{ ucfirst($dateEvenement) }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px 0; font-size:13px; color:#6b7280;">🕒 Heure</td>
                                            <td style="padding:5px 0; font-size:14px; font-weight:bold; color:#111827;">{{ $heureEvenement }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px 0; font-size:13px; color:#6b7280;">📍 Lieu</td>
                                            <td style="padding:5px 0; font-size:14px; font-weight:bold; color:#111827;">{{ $evenement->lieu }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:5px 0; font-size:13px; color:#6b7280;">🎟️ Billet</td>
                                            <td style="padding:5px 0; font-size:14px; font-weight:bold; color:#111827;">{{ ucfirst($billet->type_billet) }} · {{ $prix }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- QR code -->
                <tr>
                    <td align="center" style="padding:24px 32px 8px;">
                        <table role="presentation" cellpadding="0" cellspacing="0"
                               style="border:2px dashed #d1d5db; border-radius:16px; width:100%;">
                            <tr>
                                <td align="center" style="padding:24px 16px;">
                                    <div style="font-size:12px; font-weight:bold; color:#6b7280; text-transform:uppercase; letter-spacing:1px; margin-bottom:14px;">
                                        Billet n° {{ $numero }}
                                    </div>
                                    <img src="{{ $message->embedData($qrPng, 'qrcode.png', 'image/png') }}"
                                         width="210" height="210" alt="QR code du billet"
                                         style="display:block; margin:0 auto; border:8px solid #ffffff; border-radius:8px;">
                                    <div style="font-size:11px; color:#9ca3af; margin-top:14px; word-break:break-all; font-family:Courier New, monospace;">
                                        {{ $billet->qr_code }}
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Comment l'utiliser -->
                <tr>
                    <td style="padding:20px 32px 8px;">
                        <div style="font-size:15px; font-weight:bold; margin-bottom:10px;">Comment utiliser votre billet</div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="28" valign="top" style="padding:4px 0; font-size:14px; font-weight:bold; color:#ea580c;">1.</td>
                                <td style="padding:4px 0; font-size:14px; color:#4b5563;">Gardez cet email ou enregistrez le QR code sur votre téléphone.</td>
                            </tr>
                            <tr>
                                <td valign="top" style="padding:4px 0; font-size:14px; font-weight:bold; color:#ea580c;">2.</td>
                                <td style="padding:4px 0; font-size:14px; color:#4b5563;">Présentez le QR code à l'agent de contrôle à l'entrée.</td>
                            </tr>
                            <tr>
                                <td valign="top" style="padding:4px 0; font-size:14px; font-weight:bold; color:#ea580c;">3.</td>
                                <td style="padding:4px 0; font-size:14px; color:#4b5563;">Le billet est personnel et n'est valable <strong>qu'une seule fois</strong>.</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Récapitulatif du paiement -->
                <tr>
                    <td style="padding:20px 32px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                               style="background-color:#f9fafb; border-radius:12px;">
                            <tr>
                                <td style="padding:16px 20px;">
                                    <div style="font-size:13px; font-weight:bold; color:#374151; margin-bottom:8px;">Récapitulatif du paiement</div>
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="padding:3px 0; font-size:13px; color:#6b7280;">Référence</td>
                                            <td align="right" style="padding:3px 0; font-size:13px; color:#111827; font-weight:bold;">{{ $paiement->reference }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:3px 0; font-size:13px; color:#6b7280;">Moyen de paiement</td>
                                            <td align="right" style="padding:3px 0; font-size:13px; color:#111827; font-weight:bold;">{{ $methode }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:3px 0; font-size:13px; color:#6b7280;">Date</td>
                                            <td align="right" style="padding:3px 0; font-size:13px; color:#111827; font-weight:bold;">{{ $datePaiement }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:8px 0 0; font-size:14px; color:#111827; font-weight:bold; border-top:1px solid #e5e7eb;">Total payé</td>
                                            <td align="right" style="padding:8px 0 0; font-size:14px; color:#ea580c; font-weight:bold; border-top:1px solid #e5e7eb;">{{ $prix }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Pied de page -->
                <tr>
                    <td align="center" bgcolor="#1f2937" style="background-color:#1f2937; padding:22px 32px;">
                        <div style="font-size:16px; font-weight:bold; color:#ffffff;">Dëkkal</div>
                        <div style="font-size:12px; color:#9ca3af; margin-top:6px; line-height:18px;">
                            La plateforme de billetterie et de gestion d'événements au Sénégal.<br>
                            Cet email a été envoyé automatiquement, merci de ne pas y répondre.
                        </div>
                    </td>
                </tr>

            </table>

        </td></tr>
</table>

</body>
</html>
