{{-- Page commune « service indisponible » : erreur serveur (500) et maintenance (503).
     Autonome : aucun menu, aucune session, aucune requête en base, pour s'afficher même
     quand l'application est en difficulté (la 503 est pré-rendue par php artisan down). --}}
@php
    $assistance = (array) config('alertes.assistance', []);
    $courriel = $assistance['email'] ?? 'it.dcknowing@gmail.com';
    $whatsapp = $assistance['whatsapp'] ?? '07 67 13 19 93';
    $whatsappLien = $assistance['whatsapp_lien'] ?? 'https://wa.me/2250767131993';
@endphp
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>{{ $titreOnglet }} · COMPTAFLOW</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#f4f8ff,#fff 55%,#edf4ff);font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;color:#172b4d}.maintenance{width:min(100%,680px);background:#fff;border:1px solid #e2eaf5;border-radius:24px;padding:clamp(28px,5vw,52px);box-shadow:0 20px 70px rgba(24,68,132,.10);text-align:center}.mark{width:74px;height:74px;margin:0 auto 24px;border-radius:22px;background:#eaf1ff;display:grid;place-items:center;color:#1554c8;font-size:34px}.eyebrow{font-size:12px;font-weight:800;letter-spacing:.14em;color:#2460c0;text-transform:uppercase}.maintenance h1{font-size:clamp(26px,4vw,36px);line-height:1.15;margin:12px 0;color:#123875}.maintenance p{color:#60718d;line-height:1.75;margin:0 auto 18px;max-width:520px}.sorry{padding:15px 18px;border-radius:14px;background:#f5f8fd;color:#4d6282;font-size:14px;margin:24px 0}.contacts{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:22px}.contacts a{padding:12px 17px;border-radius:11px;background:#1554c8;color:#fff;text-decoration:none;font-weight:700;font-size:14px}.contacts a.secondary{background:#edf3ff;color:#17458f}.small{font-size:12px;color:#8492a8;margin-top:26px}.ref{display:inline-block;margin-top:4px;padding:5px 12px;border-radius:999px;background:#f1f5fb;color:#4d6282;font-size:12px;font-weight:700;letter-spacing:.04em;font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
</style></head><body><main class="maintenance" role="main">
<div class="mark" aria-hidden="true">{{ $icone ?? '⚙' }}</div><div class="eyebrow">COMPTAFLOW · DC-KNOWING</div>
<h1>{{ $titre }}</h1>
<p>{{ $texte }}</p>
<div class="sorry">{{ $excuse ?? 'Nous sommes sincèrement désolés pour ce désagrément et vous remercions de votre compréhension.' }}</div>
<p><strong>Besoin d'assistance ?</strong><br>Contactez le support technique DC-KNOWING{{ !empty($reference) ? ' en indiquant la référence ci-dessous' : '' }}.</p>
@if(!empty($reference))<div class="ref" title="Référence de l'incident">Référence : {{ $reference }}</div>@endif
<div class="contacts"><a href="mailto:{{ $courriel }}">✉ {{ $courriel }}</a><a class="secondary" href="{{ $whatsappLien }}" target="_blank" rel="noopener noreferrer">WhatsApp · {{ $whatsapp }}</a></div>
<div class="small">Merci de votre confiance · DC-KNOWING</div>
</main></body></html>
