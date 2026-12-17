@extends('emails.layouts.comptaflow')

@section('titre', 'Inscription confirmée')

@section('contenu')
@php $libellePack = $pack === 'cabinet' ? 'Pack Cabinet' : 'Pack Entreprise'; @endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
    <tr>
        <td style="background:#e7f7ee;color:#15803d;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:6px 12px;border-radius:999px;">
            &#10003;&nbsp; Inscription confirmée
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
    Merci d'avoir choisi ComptaFlow. Votre inscription est prise en compte&nbsp;: l'espace de
    <strong style="color:#0a347d;">{{ $structure }}</strong> est créé et votre
    <strong>essai gratuit de {{ $joursEssai }} jours</strong> commence aujourd'hui.
</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background:#f5f8fd;border:1px solid #e4eaf4;border-radius:12px;margin:0 0 26px;">
    <tr>
        <td style="padding:18px 20px 6px;font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#71819a;">
            Récapitulatif de votre inscription
        </td>
    </tr>
    <tr>
        <td style="padding:0 20px 14px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;font-family:Arial,Helvetica,sans-serif;font-size:14px;">
                @foreach (array_filter([
                    ($pack === 'cabinet' ? 'Cabinet' : 'Entreprise') => $structure,
                    'Pack choisi' => $libellePack,
                    'Connexion' => 'Google · ' . $email,
                    'Essai gratuit' => $finEssai ? 'jusqu\'au ' . $finEssai->format('d/m/Y') . ' inclus' : null,
                ], fn ($v) => filled($v)) as $libelle => $valeur)
                    <tr>
                        <td style="padding:9px 0;{{ $loop->last ? '' : 'border-bottom:1px solid #e4eaf4;' }}color:#64748b;">{{ $libelle }}</td>
                        <td align="right" style="text-align:right;padding:9px 0;{{ $loop->last ? '' : 'border-bottom:1px solid #e4eaf4;' }}color:#0f172a;font-weight:700;">{{ $valeur }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

<table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
    <tr>
        <td style="background:#1554c8;border-radius:10px;">
            <a href="{{ $lienConnexion }}" style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">
                Accéder à mon espace
            </a>
        </td>
    </tr>
</table>

<p style="margin:0 0 6px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Pour vous reconnecter, choisissez «&nbsp;Se connecter avec Google&nbsp;» avec ce même compte Google&nbsp;: aucun mot de passe à retenir.
</p>
<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.6;color:#64748b;">
    Une question&nbsp;? Écrivez au support DC-KNOWING&nbsp;:
    <a href="mailto:it.dcknowing@gmail.com" style="color:#1554c8;font-weight:700;text-decoration:none;">it.dcknowing@gmail.com</a>
</p>
@endsection
