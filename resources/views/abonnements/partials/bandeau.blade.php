{{-- Bandeau d'abonnement en haut des pages du client : essai gratuit, ou
     échéance proche (à partir de 15 jours ; plus visible à 7 et à 3 jours).
     Jamais pour le super admin. Inclus par components/header. --}}
@php
    $abBandeau = null;
    try {
        if (auth()->check() && !auth()->user()->isSuperAdmin()) {
            $abEspaceCabinet = request()->routeIs('accountant.space', 'accountant.space.*');
            $abCompanyId = (int) (session('current_company_id') ?: auth()->user()->company_id);
            $abBandeau = app(\App\Services\Abonnements\GestionAbonnements::class)->bandeau(
                auth()->user(),
                (!$abEspaceCabinet && $abCompanyId) ? \App\Models\Company::find($abCompanyId) : null,
                $abEspaceCabinet
            );
        }
    } catch (\Throwable $e) {
        $abBandeau = null;
    }
@endphp
@if($abBandeau)
    @php $abCle = 'ab-bandeau-' . $abBandeau['niveau'] . '-' . now()->toDateString(); @endphp
    <style>
        .ab-bandeau { display: flex; align-items: center; gap: 12px; margin: 0 1.5rem 12px; padding: 11px 16px; border-radius: 12px; font-size: 13.5px; line-height: 1.45; border: 1px solid; }
        .ab-bandeau i.ab-ic { font-size: 16px; flex: 0 0 auto; }
        .ab-bandeau .ab-txt { flex: 1 1 auto; min-width: 0; }
        .ab-bandeau .ab-jours-pastille { flex: 0 0 auto; font-weight: 800; font-size: 12px; border-radius: 999px; padding: 3px 10px; background: rgba(255,255,255,.7); }
        .ab-bandeau button { flex: 0 0 auto; border: 0; background: transparent; font-size: 16px; line-height: 1; opacity: .6; cursor: pointer; color: inherit; }
        .ab-bandeau.essai { background: #eef3fd; border-color: #c7d7f8; color: #1e3a8a; }
        .ab-bandeau.info { background: #eff6ff; border-color: #bfdbfe; color: #1e40af; }
        .ab-bandeau.alerte { background: #fff7ed; border-color: #fdba74; color: #9a3412; font-weight: 600; }
        .ab-bandeau.urgent { background: #dc2626; border-color: #b91c1c; color: #fff; font-weight: 700; box-shadow: 0 6px 18px -8px rgba(220,38,38,.6); }
        .ab-bandeau.urgent .ab-jours-pastille { background: #fff; color: #b91c1c; }
    </style>
    <div class="ab-bandeau {{ $abBandeau['niveau'] }}" role="status" id="abBandeau" data-cle="{{ $abCle }}">
        <i class="ab-ic fa-solid {{ $abBandeau['niveau'] === 'essai' ? 'fa-gift' : ($abBandeau['niveau'] === 'urgent' ? 'fa-triangle-exclamation' : 'fa-hourglass-half') }}"></i>
        <span class="ab-txt">{{ $abBandeau['texte'] }}</span>
        @if($abBandeau['jours'] !== null)
            <span class="ab-jours-pastille">J-{{ $abBandeau['jours'] }}</span>
        @endif
        @if($abBandeau['fermable'])
            <button type="button" aria-label="Masquer pour aujourd'hui" onclick="try{localStorage.setItem(this.parentNode.dataset.cle,'1')}catch(e){} this.parentNode.remove();">&times;</button>
        @endif
    </div>
    @if($abBandeau['fermable'])
        <script>try { if (localStorage.getItem(@json($abCle))) { var b = document.getElementById('abBandeau'); if (b) b.remove(); } } catch (e) {}</script>
    @endif
@endif
