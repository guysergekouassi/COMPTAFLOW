@extends('emails.layouts.comptaflow')

@section('titre', 'Votre accès est ouvert')

@section('contenu')
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
    <tr>
        <td style="background:#e7f7ee;color:#15803d;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:6px 12px;border-radius:999px;">
            &#10003;&nbsp; Inscription validée
        </td>
    </tr>
</table>

<h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:22px;line-height:1.3;color:#0a347d;">
    Bienvenue sur ComptaFlow
</h1>

<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#334155;">
    Bonjour {{ $prenom }},
</p>
<p style="margin:0 0 22px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#334155;">
    Bonne nouvelle&nbsp;: l'inscription de <strong style="color:#0a347d;">{{ $structure }}</strong> est validée.
    Votre espace est prêt et votre <strong>essai gratuit de {{ $joursEssai }} jours</strong> commence aujourd'hui.
</p>

<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
    <tr>
        <td style="background:#1554c8;border-radius:10px;">
            <a href="{{ $lienConnexion }}" style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">
                Se connecter à ComptaFlow
            </a>
        </td>
    </tr>
</table>

<p style="margin:0 0 6px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Sur la page de connexion, choisissez «&nbsp;Se connecter avec Google&nbsp;» avec le même compte Google qu'à l'inscription.
</p>
<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Une question&nbsp;? Écrivez au support DC-KNOWING&nbsp;:
    <a href="mailto:it.dcknowing@gmail.com" style="color:#1554c8;font-weight:700;text-decoration:none;">it.dcknowing@gmail.com</a>
</p>
@endsection
