{{-- Gabarit commun des pages d'erreur : autonome (aucun menu, aucune donnée de
     session), pour s'afficher même quand l'application est en difficulté.
     Jamais de détail technique ici : en production, la trace reste dans les journaux. --}}
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>{{ $titre }} · COMPTAFLOW</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#f4f8ff,#fff 55%,#edf4ff);font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;color:#172b4d}
.err{width:min(100%,620px);background:#fff;border:1px solid #e2eaf5;border-radius:22px;padding:clamp(28px,5vw,48px);box-shadow:0 20px 70px rgba(24,68,132,.10);text-align:center}
.mark{width:70px;height:70px;margin:0 auto 22px;border-radius:20px;background:#eaf1ff;display:grid;place-items:center;color:#1554c8;font-size:30px;font-weight:800}
.code{font-size:12px;font-weight:800;letter-spacing:.14em;color:#2460c0;text-transform:uppercase}
h1{font-size:clamp(24px,4vw,32px);line-height:1.2;margin:12px 0;color:#123875}
p{color:#60718d;line-height:1.7;margin:0 auto 14px;max-width:480px}
.actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:24px}
.actions a,.actions button{padding:11px 18px;border-radius:11px;background:#1554c8;color:#fff;text-decoration:none;font-weight:700;font-size:14px;border:0;cursor:pointer;font-family:inherit}
.actions .secondaire{background:#edf3ff;color:#17458f}
.small{font-size:12px;color:#8492a8;margin-top:24px}
</style></head><body><main class="err" role="main">
<div class="mark" aria-hidden="true">{{ $icone ?? '!' }}</div>
<div class="code">Erreur {{ $code }}</div>
<h1>{{ $titre }}</h1>
<p>{{ $message }}</p>
@isset($conseil)<p style="font-size:14px">{{ $conseil }}</p>@endisset
<div class="actions">
    @if($recharger ?? false)
        <button type="button" onclick="location.reload()">Recharger la page</button>
    @endif
    <a href="javascript:history.back()" class="{{ ($recharger ?? false) ? 'secondaire' : '' }}">Revenir en arrière</a>
    <a href="{{ url('/') }}" class="secondaire">Accueil</a>
</div>
<div class="small">Besoin d'aide ? Support DC-KNOWING · it.dcknowing@gmail.com</div>
</main></body></html>
