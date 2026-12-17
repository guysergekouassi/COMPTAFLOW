{{-- Bilan analytique : seuls les comptes ventilés, la part non ventilée sur une ligne à part. --}}
@include('reporting.partials.bilan_tableaux', [
    'data'       => $r['data'],
    'dataN1'     => null,
    'detail'     => $detail,
    'libN'       => 'Net',
    'cote'       => $cote,
    'synthese'   => false,
    'nonVentile' => $r['non_ventile'],
    'libNonVentile' => "Non ventilé sur l'axe (hors total)",
])
<p class="ra-legende">Le total général ne reprend que les comptes ventilés. Bilan de la comptabilité générale : actif {{ $nf($r['general']['actif']) }} · passif {{ $nf($r['general']['passif']) }}. Les lignes « Non ventilé » reprennent ce qui n'a pas de section sur l'axe ; une section seule n'est pas équilibrée en elle-même.</p>
