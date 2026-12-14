@php
    $e = $erreur;
    $ligne = fn ($libelle, $valeur) => $valeur === null || $valeur === '' ? '' :
        '<tr><td style="padding:6px 10px 6px 0;color:#64748b;font-size:13px;white-space:nowrap;vertical-align:top;">' . e($libelle) . '</td>'
        . '<td style="padding:6px 0;font-size:13px;color:#0f172a;word-break:break-all;">' . e($valeur) . '</td></tr>';
@endphp
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><title>Erreur serveur {{ $e['reference'] ?? '' }}</title></head>
<body style="margin:0;padding:24px;background:#f5f7fb;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;border:1px solid #e2e8f0;">
<tr><td style="padding:20px 28px;background:#1e40af;border-radius:14px 14px 0 0;color:#ffffff;">
    <div style="font-size:12px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">ComptaFlow · alerte technique</div>
    <div style="font-size:19px;font-weight:bold;margin-top:4px;">Erreur serveur {{ $e['reference'] ?? '' }}</div>
</td></tr>
<tr><td style="padding:22px 28px;">
    <p style="margin:0 0 6px;font-size:12px;color:#64748b;">{{ $e['classe'] ?? '' }}</p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.5;color:#b91c1c;font-weight:bold;word-break:break-word;">{{ \Illuminate\Support\Str::limit($e['message'] ?? '', 600) }}</p>

    @if(($e['occurrences_periode'] ?? 1) > 1)
        <p style="margin:0 0 16px;padding:10px 14px;background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;font-size:13px;color:#9a3412;">
            {{ $e['occurrences_periode'] }} occurrences depuis la dernière alerte (un seul courriel par erreur toutes les {{ $e['periode_minutes'] ?? 10 }} minutes).
        </p>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin-bottom:16px;">
        {!! $ligne('Fichier', ($e['fichier'] ?? '') . ':' . ($e['ligne'] ?? '')) !!}
        @if(($e['leve_dans'] ?? null) && $e['leve_dans'] !== ($e['fichier'] ?? '') . ':' . ($e['ligne'] ?? ''))
            {!! $ligne('Levée dans', $e['leve_dans']) !!}
        @endif
        {!! $ligne('URL', $e['url'] ?? null) !!}
        {!! $ligne('Méthode', $e['methode'] ?? null) !!}
        {!! $ligne('Utilisateur', $e['utilisateur'] ?? 'Non connecté') !!}
        {!! $ligne('Entreprise', $e['entreprise'] ?? '—') !!}
        {!! $ligne('Adresse IP', $e['ip'] ?? null) !!}
        {!! $ligne('Date', $e['date'] ?? null) !!}
        {!! $ligne('Occurrences (total)', $e['occurrences_total'] ?? null) !!}
    </table>

    <div style="font-size:12px;color:#64748b;margin-bottom:6px;">Trace (début)</div>
    <pre style="margin:0 0 18px;padding:12px 14px;background:#0f172a;color:#e2e8f0;border-radius:10px;font-size:11px;line-height:1.5;white-space:pre-wrap;word-break:break-all;">{{ $e['trace'] ?? '' }}</pre>

    @if(!empty($e['lien']))
        <p style="margin:0 0 18px;"><a href="{{ $e['lien'] }}" style="display:inline-block;padding:10px 18px;background:#1e40af;color:#ffffff;border-radius:10px;text-decoration:none;font-weight:bold;font-size:14px;">Voir dans le journal des erreurs</a></p>
    @endif
    <p style="margin:0;font-size:12px;color:#94a3b8;">Courriel automatique · Super Admin › Pilotage › Erreurs &amp; maintenance.</p>
</td></tr></table>
</td></tr></table>
</body></html>
