@php
    // Logo joint à l'email (cid:) quand le message est construit par le mailer ;
    // en aperçu (pas de $message), image intégrée en data URI.
    $logoB64 = trim((string) @file_get_contents(public_path('assets/img/comptaflow-logo.png.b64')));
    if ($logoB64 !== '' && isset($message) && method_exists($message, 'embedData')) {
        $logoSrc = $message->embedData(base64_decode($logoB64), 'comptaflow-logo.png', 'image/png');
    } else {
        $logoSrc = $logoB64 !== '' ? 'data:image/png;base64,' . $logoB64 : null;
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'ComptaFlow')</title>
</head>
<body style="margin:0;padding:0;background:#f5f8fd;font-family:'Plus Jakarta Sans',Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background:#f5f8fd;padding:32px 12px;">
    <tr>
        <td align="center" style="text-align:center;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;max-width:560px;margin:0 auto;text-align:left;">
                <tr>
                    <td align="center" style="text-align:center;padding:0 0 20px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                            <tr>
                                @if ($logoSrc)
                                    <td style="padding-right:10px;vertical-align:middle;">
                                        <img src="{{ $logoSrc }}" width="40" height="40" alt="ComptaFlow" style="display:block;border:0;">
                                    </td>
                                @endif
                                <td style="vertical-align:middle;font-family:Arial,Helvetica,sans-serif;font-size:17px;font-weight:800;letter-spacing:.02em;color:#0a347d;">
                                    COMPTAFLOW
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="background:#ffffff;border:1px solid #e4eaf4;border-radius:16px;overflow:hidden;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;">
                            <tr>
                                <td style="height:6px;background:#1554c8;background-image:linear-gradient(100deg,#1554c8,#071f4d);font-size:0;line-height:0;">&nbsp;</td>
                            </tr>
                            <tr>
                                <td style="padding:32px 36px 30px;text-align:left;">
                                    @yield('contenu')
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="text-align:center;padding:18px 24px 0;font-size:12px;line-height:1.6;color:#71819a;">
                        Cet email vous a été envoyé automatiquement par ComptaFlow. Merci de ne pas y répondre.<br>
                        © {{ date('Y') }} ComptaFlow — Gestion &amp; pilotage comptable
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
