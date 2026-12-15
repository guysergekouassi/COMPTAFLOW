@extends('emails.layouts.comptaflow')

@section('titre', 'Réinitialisation impossible')

@section('contenu')
    <h1 style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:800;color:#0b3478;">
        Réinitialisation impossible
    </h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Bonjour {{ trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) }},</p>
    <p style="margin:0 0 18px;font-size:15px;line-height:1.6;">
        Une demande de réinitialisation du mot de passe a été faite pour votre compte ComptaFlow
        (<strong>{{ $user->email_adresse }}</strong>), mais elle ne peut pas aboutir :
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
        <tr>
            <td style="background:#fff5f5;border:1px solid #f5c2c0;border-radius:10px;padding:12px 14px;font-size:14px;line-height:1.55;color:#8a1c14;">
                {{ $motif }}
            </td>
        </tr>
    </table>
    <p style="margin:0;font-size:13px;line-height:1.6;color:#62748f;">
        Vous n'êtes pas à l'origine de cette demande ? Ignorez simplement cet email.
    </p>
@endsection
