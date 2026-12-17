<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')
@include('analytique.rapport.partials.styles')
@include('reporting.partials.bilan_styles')
@include('analytique.etats.partials.styles')

@php
    [$titreEtat] = $etats[$etat];
    $base = array_filter([
        'axe_id' => $axe->id ?? null, 'section_id' => $section->id ?? null,
        'date_debut' => $filtres['date_debut'] ?? null, 'date_fin' => $filtres['date_fin'] ?? null,
        'detail' => $detail ? 1 : null,
    ]);
    $lien = fn ($e, $plus = []) => $regroupe
        ? route('analytique.etats', array_merge($base, ['onglet' => $e], $plus))
        : route('analytique.etat', array_merge(['etat' => $e], $base, $plus));
    $ici = fn ($plus) => $lien($etat, $plus);
    $avecDetail = in_array($etat, ['resultat', 'bilan'], true);
    $perim = $section ? $section->code . ' – ' . $section->libelle : 'Toutes les sections (consolidé)';
@endphp

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => $regroupe ? 'États <span class="text-gradient">analytiques</span>' : e($titreEtat) . ' <span class="text-gradient">analytique</span>'])

            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">
                <div class="ra-page"><div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge bg-label-primary px-3 py-2 rounded-pill"><i class="bx bx-calendar me-1"></i> {{ $exercice->intitule ?? 'Aucun exercice' }}</span>
                        <span class="text-muted small">Seuls les comptes ventilés figurent dans l'état ; la part non ventilée est sur une ligne à part · montants en FCFA</span>
                        @unless($regroupe)
                            <a class="ms-auto small fw-bold" href="{{ route('analytique.etats', array_merge($base, ['onglet' => $etat])) }}"><i class="bx bx-layer"></i> Tous les états analytiques</a>
                        @endunless
                    </div>

                    @if($regroupe)
                        <div class="ea-onglets" role="tablist" aria-label="États">
                            @foreach($etats as $k => [$lib, $icone])
                                <a href="{{ $lien($k) }}" class="{{ $etat === $k ? 'on' : '' }}" role="tab" aria-selected="{{ $etat === $k ? 'true' : 'false' }}"><i class="bx {{ $icone }}"></i>{{ $lib }}</a>
                            @endforeach
                        </div>
                    @endif

                    <form method="GET" action="{{ $regroupe ? route('analytique.etats') : route('analytique.etat', $etat) }}" class="ra-barre-outils" id="eaFiltres">
                        @if($regroupe)<input type="hidden" name="onglet" value="{{ $etat }}">@endif
                        <div class="ra-dates">
                            <span class="small text-muted fw-bold">Axe</span>
                            <select name="axe_id" onchange="this.form.section_id.value=''; this.form.submit()">
                                @foreach($axes as $a)
                                    <option value="{{ $a->id }}" @selected($axe && $axe->id === $a->id)>{{ $a->code }} – {{ $a->libelle }}</option>
                                @endforeach
                            </select>
                            <span class="small text-muted fw-bold">Section</span>
                            <select name="section_id" onchange="this.form.submit()">
                                <option value="">Toutes (consolidé)</option>
                                @foreach($sections as $s)
                                    <option value="{{ $s->id }}" @selected($section && $section->id === $s->id)>{{ $s->code }} – {{ $s->libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ra-dates">
                            <span class="small text-muted fw-bold">Du</span>
                            <input type="date" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}">
                            <span class="small text-muted fw-bold">au</span>
                            <input type="date" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}">
                            <button class="btn btn-sm btn-primary fw-bold" type="submit">Calculer</button>
                        </div>
                        @if($avecDetail)
                            <label class="ra-dates mb-0" style="cursor:pointer;">
                                <input type="checkbox" name="detail" value="1" @checked($detail) onchange="this.form.submit()">
                                <span class="small fw-bold">Comptes</span>
                            </label>
                        @endif

                        <span style="flex: 1"></span>

                        <div class="ra-seg" role="group" aria-label="Impression">
                            <button type="button" data-mode="couleur" class="on"><i class="bx bxs-palette me-1"></i>Couleur</button>
                            <button type="button" data-mode="nb"><i class="bx bx-adjust me-1"></i>Noir &amp; blanc</button>
                        </div>
                        <a id="raPdf" class="btn btn-sm btn-danger fw-bold" href="{{ route('analytique.etats.pdf', array_merge($base, ['etat' => $etat])) }}">
                            <i class="bx bxs-file-pdf me-1"></i> PDF
                        </a>
                    </form>

                    @if(!$axe)
                        <div class="ra-carte-page"><div class="ra-vide">
                            <i class="bx bx-sitemap fs-1 d-block mb-2"></i>
                            Aucun axe analytique n'est encore paramétré. Créez vos axes et sections dans « Axes analytiques », ou importez-les.
                        </div></div>
                    @else
                        <div class="ra-carte-page">
                            <div class="ra-tete">
                                <div>
                                    <h3>{{ $titreEtat }} analytique</h3>
                                    <p>Axe {{ $axe->code }} – {{ $axe->libelle }} · {{ $perim }}</p>
                                </div>
                                @if($regroupe)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('analytique.etat', array_merge(['etat' => $etat], $base)) }}"><i class="bx bx-link-external me-1"></i>Ouvrir sur sa page</a>
                                @endif
                            </div>
                            <div class="ra-zone bl-zone {{ $etat === 'bilan' ? 'p-3' : 'ra-defile' }}" id="raZone">
                                @include('analytique.etats.partials.' . $etat, ['cote' => true])
                            </div>
                        </div>
                    @endif
                </div></div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Même choix couleur / noir et blanc que le bilan et le rapport analytique ; le PDF le suit.
    var zone = document.getElementById('raZone');
    var pdf = document.getElementById('raPdf');
    var boutons = document.querySelectorAll('.ra-seg button');
    function appliquer(mode) {
        if (zone) { zone.classList.toggle('ra-mono', mode === 'nb'); zone.classList.toggle('bl-mono', mode === 'nb'); }
        boutons.forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode); });
        if (pdf) { var u = new URL(pdf.href); u.searchParams.set('couleur', mode); pdf.href = u.toString(); }
        try { localStorage.setItem('cf_etats_impression', mode); } catch (e) {}
    }
    boutons.forEach(function (b) { b.addEventListener('click', function () { appliquer(b.dataset.mode); }); });
    var mode = 'couleur';
    try { mode = localStorage.getItem('cf_etats_impression') || 'couleur'; } catch (e) {}
    appliquer(mode);
})();
</script>
</body>
</html>
