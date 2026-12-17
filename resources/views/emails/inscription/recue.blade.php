@extends('emails.layouts.comptaflow')

@section('titre', 'Inscription prise en compte')

@section('contenu')
@php $libellePack = $pack === 'cabinet' ? 'Pack Cabinet' : 'Pack Entreprise'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
    <tr>
        <td style="background:#fff4e5;color:#b45309;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:6px 12px;border-radius:999px;">
            &#9203;&nbsp; En cours de validation
        </td>
    </tr>
</table>

<h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:22px;line-height:1.3;color:#0a347d;">
    Votre inscription est bien prise en compte
</h1>

<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#334155;">
    Bonjour {{ $prenom }},
</p>
<p style="margin:0 0 22px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#334155;">
    Merci d'avoir choisi ComptaFlow. Nous avons bien reçu la demande d'inscription de
    <strong style="color:#0a347d;">{{ $structure }}</strong>. Notre équipe la vérifie en ce moment&nbsp;:
    vous recevrez un email dès que votre accès sera ouvert.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background:#f5f8fd;border:1px solid #e4eaf4;border-radius:12px;margin:0 0 24px;">
    <tr>
        <td style="padding:18px 20px 6px;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#71819a;">
            Récapitulatif de votre demande
        </td>
    </tr>
    <tr>
        <td style="padding:0 20px 14px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;font-family:Arial,Helvetica,sans-serif;font-size:14px;">
                <tr>
                    <td style="padding:9px 0;border-bottom:1px solid #e4eaf4;color:#64748b;">{{ $pack === 'cabinet' ? 'Cabinet' : 'Entreprise' }}</td>
                    <td align="right" style="text-align:right;padding:9px 0;border-bottom:1px solid #e4eaf4;color:#0f172a;font-weight:700;">{{ $structure }}</td>
                </tr>
                <tr>
                    <td style="padding:9px 0;border-bottom:1px solid #e4eaf4;color:#64748b;">Pack choisi</td>
                    <td align="right" style="text-align:right;padding:9px 0;border-bottom:1px solid #e4eaf4;color:#0f172a;font-weight:700;">{{ $libellePack }}</td>
                </tr>
                <tr>
                    <td style="padding:9px 0;border-bottom:1px solid #e4eaf4;color:#64748b;">Connexion</td>
                    <td align="right" style="text-align:right;padding:9px 0;border-bottom:1px solid #e4eaf4;color:#0f172a;font-weight:700;">Google &middot; {{ $email }}</td>
                </tr>
                <tr>
                    <td style="padding:9px 0;color:#64748b;">Statut</td>
                    <td align="right" style="text-align:right;padding:9px 0;color:#b45309;font-weight:700;">En cours de validation</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<p style="margin:0 0 12px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#0a347d;">Et ensuite&nbsp;?</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:#334155;margin:0 0 24px;">
    @foreach ([
        'Notre équipe vérifie votre demande.',
        'Vous recevez un email dès que votre accès est ouvert.',
        'Vous vous connectez avec Google : votre essai gratuit de 7 jours commence à ce moment-là.',
    ] as $i => $etape)
        <tr>
            <td width="34" valign="top" style="padding:0 0 10px;">
                <div style="width:24px;height:24px;line-height:24px;border-radius:50%;background:#1554c8;color:#ffffff;text-align:center;font-size:12px;font-weight:700;">{{ $i + 1 }}</div>
            </td>
            <td valign="top" style="padding:3px 0 10px;">{{ $etape }}</td>
        </tr>
    @endforeach
</table>

<p style="margin:0 0 6px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Aucun paiement ne vous est demandé à ce stade.
</p>
<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Une question&nbsp;? Écrivez au support DC-KNOWING&nbsp;:
    <a href="mailto:it.dcknowing@gmail.com" style="color:#1554c8;font-weight:700;text-decoration:none;">it.dcknowing@gmail.com</a>
</p>
@endsection
