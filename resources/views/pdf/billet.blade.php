<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Billet Dëkkal</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; color: #1f2937; margin: 0; padding: 0; font-size: 13px; }
  .page { padding: 30px; }
  .entete { background: #ea580c; color: #ffffff; padding: 22px 28px; }
  .entete .marque { font-size: 26px; font-weight: bold; }
  .entete .sous-titre { font-size: 12px; margin-top: 4px; color: #ffedd5; }
  .carte { border: 2px solid #e5e7eb; border-top: none; }
  .titre { font-size: 22px; font-weight: bold; padding: 22px 28px 6px 28px; }
  .categorie { padding: 0 28px 14px 28px; color: #ea580c; font-weight: bold; font-size: 12px; }
  table { border-collapse: collapse; width: 100%; }
  td { vertical-align: top; }
  .infos td { padding: 10px 28px; }
  .etiquette { font-size: 10px; text-transform: uppercase; color: #9ca3af; letter-spacing: 1px; }
  .valeur { font-size: 14px; font-weight: bold; margin-top: 3px; }
  .separateur { border-top: 2px dashed #d1d5db; margin: 16px 0; }
  .qr { text-align: center; padding: 10px 28px 24px 28px; }
  .qr img { width: 200px; height: 200px; }
  .code { font-size: 10px; color: #6b7280; margin-top: 6px; word-break: break-all; }
  .pied { padding: 0 28px 22px 28px; font-size: 10px; color: #6b7280; text-align: center; }
  .badge { display: inline-block; background: #fff7ed; color: #c2410c; padding: 3px 10px; border-radius: 10px; font-size: 11px; font-weight: bold; }
</style>
</head>
<body>
<div class="page">

  <div class="entete">
    <div class="marque">Dëkkal</div>
    <div class="sous-titre">Billet d'entrée officiel</div>
  </div>

  <div class="carte">
    <div class="titre">{{ $evenement->titre }}</div>
    @if ($evenement->categorie)
      <div class="categorie">{{ $evenement->categorie->libelle }}</div>
    @endif

    <table class="infos">
      <tr>
        <td width="50%">
          <div class="etiquette">Date et heure</div>
          <div class="valeur">{{ \Carbon\Carbon::parse($evenement->date_debut)->locale('fr')->translatedFormat('d F Y à H:i') }}</div>
        </td>
        <td width="50%">
          <div class="etiquette">Lieu</div>
          <div class="valeur">{{ $evenement->lieu }}</div>
        </td>
      </tr>
      <tr>
        <td>
          <div class="etiquette">Titulaire</div>
          <div class="valeur">{{ $participant?->name }}</div>
        </td>
        <td>
          <div class="etiquette">Type de billet</div>
          <div class="valeur"><span class="badge">{{ strtoupper($billet->type_billet ?? 'Standard') }}</span></div>
        </td>
      </tr>
      <tr>
        <td>
          <div class="etiquette">Prix</div>
          <div class="valeur">
            {{ $billet->prix == 0 ? 'Gratuit' : number_format((float) $billet->prix, 0, ',', ' ') . ' FCFA' }}
          </div>
        </td>
        <td>
          <div class="etiquette">Numéro de billet</div>
          <div class="valeur">N° {{ str_pad((string) $billet->id, 6, '0', STR_PAD_LEFT) }}</div>
        </td>
      </tr>
    </table>

    <div class="separateur"></div>

    <div class="qr">
      <img src="{{ $qr }}" alt="QR code">
      <div class="code">{{ $billet->qr_code }}</div>
    </div>

    <div class="pied">
      Présentez ce QR code à l'entrée. Il est unique et ne peut être utilisé qu'une seule fois.
    </div>
  </div>

</div>
</body>
</html>