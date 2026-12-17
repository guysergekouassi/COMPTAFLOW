{{-- Abonnement échu : page autonome (aucun menu), affichée à la place de toute
     page du dossier quand l'abonnement qui le couvre est arrivé à échéance ou
     a été suspendu. Elle dit qui contacter : le cabinet, ou DC-KNOWING. --}}
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>{{ $blocage['titre'] }} · COMPTAFLOW</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:linear-gradient(135deg,#f4f8ff,#fff 55%,#edf4ff);font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;color:#172b4d}
.abe{width:min(100%,640px);background:#fff;border:1px solid #e2eaf5;border-radius:22px;padding:clamp(28px,5vw,46px);box-shadow:0 20px 70px rgba(24,68,132,.10);text-align:center}
.abe-mark{width:70px;height:70px;margin:0 auto 20px;border-radius:20px;background:#fff4e5;display:grid;place-items:center;color:#c2410c}
.abe-mark svg{width:34px;height:34px}
.abe-code{font-size:12px;font-weight:800;letter-spacing:.14em;color:#c2410c;text-transform:uppercase}
h1{font-size:clamp(22px,4vw,30px);line-height:1.25;margin:10px 0 14px;color:#123875}
p{color:#60718d;line-height:1.7;margin:0 auto 14px;max-width:500px}
.abe-contact{margin:22px auto 0;max-width:460px;background:#f5f8ff;border:1px solid #dbe6fb;border-radius:14px;padding:14px 18px;text-align:left}
.abe-contact b{display:block;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#1e40af;margin-bottom:4px}
.abe-contact span{color:#1e293b;font-weight:600;font-size:14px;word-break:break-word}
.abe-motif{font-size:13px;color:#9a3412;background:#fff7ed;border-radius:10px;padding:8px 12px;display:inline-block}
.abe-actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:26px}
.abe-actions button,.abe-actions a{padding:11px 18px;border-radius:11px;background:#1e40af;color:#fff;text-decoration:none;font-weight:700;font-size:14px;border:0;cursor:pointer;font-family:inherit}
.abe-actions .sec{background:#edf3ff;color:#17458f}
</style></head><body><main class="abe" role="main">
<div class="abe-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M10 14l4 4M14 14l-4 4"/></svg></div>
<div class="abe-code">Accès suspendu</div>
<h1>{{ $blocage['titre'] }}</h1>
<p>{{ $blocage['message'] }}</p>
@if(!empty($blocage['motif']))
    <p class="abe-motif">Motif : {{ $blocage['motif'] }}</p>
@endif
<div class="abe-contact">
    <b>{{ $blocage['contact_titre'] }}</b>
    <span>{{ $blocage['contact'] }}</span>
</div>
<div class="abe-actions">
    @if(!empty($blocage['voir_offres']) && Route::has('landing.pricing'))
        <a href="{{ route('landing.pricing') }}">Voir les offres</a>
    @endif
    @auth
        @if(($blocage['autres_dossiers'] ?? false) && Route::has('accountant.space') && auth()->user()->aAccesMonEspace() && !request()->routeIs('accountant.space*'))
            <a href="{{ route('accountant.space') }}" class="sec">Mes autres dossiers</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" style="margin:0">
            @csrf
            <button type="submit">Se déconnecter</button>
        </form>
    @endauth
</div>
</main></body></html>
