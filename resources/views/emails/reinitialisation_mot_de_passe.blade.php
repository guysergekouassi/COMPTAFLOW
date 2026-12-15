@extends('emails.layouts.comptaflow')

@section('titre', 'Réinitialisation de votre mot de passe')

@section('contenu')
    <h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:800;color:#0b3478;">
        Réinitialisation de votre mot de passe
    </h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Bonjour {{ trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) ?: '' }},</p>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">
        Nous avons reçu une demande de réinitialisation du mot de passe de votre compte ComptaFlow
        (<strong>{{ $user->email_adresse }}</strong>).
    </p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;">
        Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe.
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto 24px;">
        <tr>
            <td style="border-radius:10px;background:#1554c8;background-image:linear-gradient(100deg,#1554c8,#071f4d);">
                <a href="{{ $lien }}" style="display:inline-block;padding:14px 30px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;">
                    Choisir un nouveau mot de passe
                </a>
            </td>
        </tr>
    </table>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
        <tr>
            <td style="background:#eef4ff;border:1px solid #d6e1f2;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55;color:#24436f;">
                Ce lien est valable <strong>{{ $minutes }} minutes</strong> et ne peut servir qu'une seule fois.
                Après la réinitialisation, toutes vos sessions ouvertes seront fermées.
            </td>
        </tr>
    </table>
    <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#62748f;">
        Vous n'êtes pas à l'origine de cette demande ? Ignorez simplement cet email : votre mot de passe actuel reste inchangé.
    </p>
    <p style="margin:0;font-size:12px;line-height:1.6;color:#71819a;">
        Si le bouton ne fonctionne pas, copiez cette adresse dans votre navigateur :<br>
        <a href="{{ $lien }}" style="color:#1554c8;word-break:break-all;">{{ $lien }}</a>
    </p>
@endsection
