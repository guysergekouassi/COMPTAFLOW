@extends('emails.layouts.comptaflow')

@section('titre', 'Nouvelle inscription à valider')

@section('contenu')
@php $libellePack = $pack === 'cabinet' ? 'Pack Cabinet' : 'Pack Entreprise'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
    <tr>
        <td style="background:#e8effc;color:#1554c8;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:6px 12px;border-radius:999px;">
            &#128276;&nbsp; Inscription à valider
        </td>
    </tr>
</table>

<h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:22px;line-height:1.3;color:#0a347d;">
    {{ $structure }} demande l'ouverture d'un compte
</h1>

<p style="margin:0 0 22px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#334155;">
    Une nouvelle inscription par Google vient d'être faite sur ComptaFlow. Le compte reste
    <strong>inactif</strong> tant que vous ne l'avez pas validé.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background:#f5f8fd;border:1px solid #e4eaf4;border-radius:12px;margin:0 0 26px;">
    <tr>
        <td style="padding:6px 20px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;font-family:Arial,Helvetica,sans-serif;font-size:14px;">
                @foreach (array_filter([
                    ($pack === 'cabinet' ? 'Cabinet' : 'Entreprise') => $structure,
                    'Pack choisi' => $libellePack,
                    'Responsable' => $responsable,
                    'Email (Google)' => $email,
                    'Téléphone' => $telephone,
                    'Reçue le' => $recueLe->format('d/m/Y à H:i'),
                ], fn ($v) => filled($v)) as $libelle => $valeur)
                    <tr>
                        <td style="padding:10px 0;{{ $loop->last ? '' : 'border-bottom:1px solid #e4eaf4;' }}color:#64748b;">{{ $libelle }}</td>
                        <td align="right" style="text-align:right;padding:10px 0;{{ $loop->last ? '' : 'border-bottom:1px solid #e4eaf4;' }}color:#0f172a;font-weight:700;">{{ $valeur }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
    <tr>
        <td style="background:#1554c8;border-radius:10px;">
            <a href="{{ $lienValidation }}" style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">
                Valider l'inscription
            </a>
        </td>
    </tr>
</table>

<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Dans «&nbsp;Contrôle d'accès&nbsp;», le compte apparaît avec le statut «&nbsp;À valider&nbsp;» : le bouton
    «&nbsp;Valider&nbsp;» ouvre l'accès, démarre l'essai gratuit de 7 jours et prévient le client par email.
</p>
@endsection
