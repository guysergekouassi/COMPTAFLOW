<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-bs-theme="light">
@include('components.head')
@include('gouvernance._style')
<style>
    /* Frise du journal */
    .ctl-jour { padding: 10px 18px 6px; font-size: 12px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: .05em; background: #f8fafc; border-bottom: 1px solid var(--bord); display: flex; justify-content: space-between; }
    .ctl-jour span { color: var(--gris); font-weight: 600; text-transform: none; letter-spacing: 0; }
    .ctl-ligne { display: grid; grid-template-columns: 52px 32px minmax(0, 1fr) auto; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #f1f5f9; align-items: start; }
    .ctl-ligne:last-child { border-bottom: 0; }
    .ctl-heure { font-size: 12.5px; font-weight: 700; color: #334155; padding-top: 7px; font-variant-numeric: tabular-nums; }
    .ctl-texte { padding-top: 5px; line-height: 1.45; min-width: 0; }
    .ctl-texte strong { color: var(--encre); }
    .ctl-texte .obj { color: var(--encre); font-weight: 600; }
    .ctl-meta { display: flex; gap: 6px; align-items: center; padding-top: 4px; }
    @media (max-width: 760px) { .ctl-ligne { grid-template-columns: 44px minmax(0, 1fr); } .ctl-ligne .gv-avatar, .ctl-meta { display: none; } }

    /* Éléments supprimés */
    .ctl-reste { display: flex; flex-direction: column; gap: 4px; min-width: 120px; }
    .ctl-reste .barre { height: 6px; background: #eef2f7; border-radius: 99px; overflow: hidden; }
    .ctl-reste .barre i { display: block; height: 100%; background: #60a5fa; border-radius: 99px; }
    .ctl-reste.urgent .barre i { background: #f87171; }
    .ctl-reste small { font-size: 11.5px; color: var(--gris); font-weight: 600; }
    .ctl-reste.urgent small { color: #b91c1c; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Contrôle <span style="color:#2563eb">& audit</span>'])

            <div class="content-wrapper">
                <div class="gv">
                    @php
                        $onglets = [
                            'journal'   => ['fa-clock-rotate-left', "Journal d'activité"],
                            'ia'        => ['fa-wand-magic-sparkles', "Audit de l'IA"],
                            'supprimes' => ['fa-trash-can-arrow-up', 'Éléments supprimés'],
                        ];
                        // Les filtres communs (période, utilisateur) suivent d'un onglet à l'autre.
                        $garde = array_filter(request()->only(['du', 'au', 'utilisateur']));
                    @endphp

                    <nav class="gv-onglets gv-flex" aria-label="Sections du contrôle">
                        @foreach($onglets as $cle => [$icone, $libelle])
                            <a href="{{ route('admin.controle', ['onglet' => $cle] + $garde) }}" class="{{ $onglet === $cle ? 'on' : '' }}">
                                <i class="fa-solid {{ $icone }}"></i> {{ $libelle }}
                            </a>
                        @endforeach
                    </nav>

                    @if($onglet === 'journal')
                        @include('gouvernance.controle._journal')
                    @elseif($onglet === 'ia')
                        <p class="gv-intro">Ce que l'assistant IA a fait pour <strong>{{ $entreprise->company_name ?? 'cette entreprise' }}</strong> : volume, réussite, corrections.</p>
                        <div class="gv-carte" style="margin-bottom:14px">
                            <form method="GET" action="{{ route('admin.controle') }}" class="gv-filtres gv-flex">
                                <input type="hidden" name="onglet" value="ia">
                                <div class="gv-champ"><label for="ia-du">Du</label><input type="date" id="ia-du" name="du" value="{{ request('du') }}"></div>
                                <div class="gv-champ"><label for="ia-au">Au</label><input type="date" id="ia-au" name="au" value="{{ request('au') }}"></div>
                                <button class="gv-btn bleu" type="submit"><i class="fa-solid fa-filter"></i> Appliquer</button>
                                @if(request('du') || request('au'))
                                    <a class="gv-btn clair" href="{{ route('admin.controle', ['onglet' => 'ia']) }}">Toute la période</a>
                                @endif
                            </form>
                        </div>
                        @if(is_null($ia))
                            <div class="gv-carte">
                                <div class="gv-vide">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <h3>Pas encore d'indicateurs IA</h3>
                                    <p>Les indicateurs de l'assistant IA (documents analysés, taux de réussite, corrections) s'afficheront ici dès que le suivi de l'IA sera activé pour votre entreprise.</p>
                                </div>
                            </div>
                        @else
                            @includeIf('gouvernance.controle._ia', ['ia' => $ia])
                        @endif
                    @else
                        @include('gouvernance.controle._supprimes')
                    @endif
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>
</body>
</html>
