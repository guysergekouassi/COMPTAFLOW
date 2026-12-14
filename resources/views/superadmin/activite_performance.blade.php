@extends('superadmin.layout', [
    'titre' => 'Activité <span class="text-gradient">&amp; performance</span>',
])

@php
    $n = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $duree = fn ($ms) => \App\Services\Superadmin\MesuresPerformance::duree($ms);
    $quand = function ($d) {
        if (!$d) return 'Jamais';
        if ($d->isToday()) return "Aujourd'hui, " . $d->format('H:i');
        if ($d->isYesterday()) return 'Hier, ' . $d->format('H:i');
        return $d->locale('fr')->diffForHumans();
    };
    $filtres = array_filter(['periode' => $jours, 'entreprise' => $companyId ?: null, 'utilisateur' => $userId ?: null]);
    $lien = fn (array $p) => route('superadmin.activite', array_filter(array_merge(['onglet' => $onglet], $filtres, $p), fn ($v) => $v !== null && $v !== 0 && $v !== ''));
    $couleurDuree = fn ($ms) => $ms >= 1000 ? 'rouge' : ($ms >= 400 ? 'orange' : 'vert');
@endphp

@push('styles')
<style>
.ap-tete { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
.content-wrapper .ap-tete > * { width:auto !important; }
.ap-filtre-actif { display:inline-flex; align-items:center; gap:6px; background:#eff6ff; color:#1e40af; border-radius:20px; padding:4px 6px 4px 12px; font-size:12px; font-weight:700; }
.ap-filtre-actif a { color:#1e40af; width:20px; height:20px; display:grid; place-items:center; border-radius:50%; background:#dbeafe; text-decoration:none; }
.ap-temps { font-weight:800; }
.ap-temps.vert { color:#047857; } .ap-temps.orange { color:#b45309; } .ap-temps.rouge { color:#b91c1c; }
.ap-route { font-size:11px; color:#94a3b8; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; }
.ap-type { font-size:10.5px; font-weight:700; border-radius:6px; padding:1px 7px; }
.ap-type.page { background:#eff6ff; color:#1e40af; } .ap-type.action { background:#f5f3ff; color:#6d28d9; }
.ap-fil { max-height:720px; overflow:auto; padding-right:4px; }
.ap-entreprise-evt { color:#1e40af; font-weight:700; text-decoration:none; }
</style>
@endpush

@section('contenu')

<div class="ap-tete">
    <nav class="sa-onglets" aria-label="Sections">
        <a href="{{ route('superadmin.activite', array_merge($filtres, ['onglet' => 'activite'])) }}" class="{{ $onglet === 'activite' ? 'on' : '' }}"><i class="fa-solid fa-wave-square"></i>Activité</a>
        <a href="{{ route('superadmin.activite', array_merge($filtres, ['onglet' => 'performance'])) }}" class="{{ $onglet === 'performance' ? 'on' : '' }}"><i class="fa-solid fa-gauge-high"></i>Performance</a>
    </nav>

    <form method="GET" action="{{ route('superadmin.activite') }}" class="sa-filtres" id="apFiltres">
        <input type="hidden" name="onglet" value="{{ $onglet }}">
        <div><label for="apPeriode">Période</label>
            <select name="periode" id="apPeriode" onchange="this.form.submit()">
                @foreach($periodes as $v => $l)<option value="{{ $v }}" @selected($jours === $v)>{{ $l }}</option>@endforeach
            </select></div>
        <div><label for="apEntreprise">Entreprise</label>
            <select name="entreprise" id="apEntreprise" onchange="this.form.submit()">
                <option value="">Toutes les entreprises</option>
                @foreach($companies as $co)<option value="{{ $co->id }}" @selected($companyId === $co->id)>{{ $co->company_name }}</option>@endforeach
            </select></div>
        <div><label for="apUtilisateur">Utilisateur</label>
            <select name="utilisateur" id="apUtilisateur" onchange="this.form.submit()">
                <option value="">Tous les utilisateurs</option>
                @foreach($utilisateurs as $u)<option value="{{ $u->id }}" @selected($userId === $u->id)>{{ trim($u->name . ' ' . $u->last_name) }}</option>@endforeach
            </select></div>
        <noscript><button class="sa-btn" type="submit">Filtrer</button></noscript>
    </form>
</div>

@if($companyId || $userId)
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        @if($companyId)<span class="ap-filtre-actif"><i class="fa-solid fa-building"></i>{{ $nomsEntreprises[$companyId] ?? '' }}<a href="{{ $lien(['entreprise' => null]) }}" title="Retirer ce filtre">×</a></span>@endif
        @if($userId)<span class="ap-filtre-actif"><i class="fa-solid fa-user"></i>{{ $nomsUtilisateurs[$userId] ?? '' }}<a href="{{ $lien(['utilisateur' => null]) }}" title="Retirer ce filtre">×</a></span>@endif
    </div>
@endif

@if($onglet === 'activite')
    {{-- ═══════════════════════ ACTIVITÉ ═══════════════════════ --}}
    <div class="sa-kpis">
        <div class="sa-kpi sa-c-bleu"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-building-circle-check"></i></span><span class="sa-kpi-lib">Entreprises actives</span></div>
            <div class="sa-kpi-val">{{ $n($kpi['entreprises_actives']) }} <small>/ {{ $n($kpi['entreprises_total']) }}</small></div>
            <div class="sa-kpi-bas">Au moins une action sur la période</div></div>
        <div class="sa-kpi sa-c-vert"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-users"></i></span><span class="sa-kpi-lib">Utilisateurs actifs</span></div>
            <div class="sa-kpi-val">{{ $n($kpi['utilisateurs_actifs']) }}</div>
            <div class="sa-kpi-bas">Ont saisi ou modifié quelque chose</div></div>
        <div class="sa-kpi sa-c-violet"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-pen-to-square"></i></span><span class="sa-kpi-lib">Lignes d'écriture saisies</span></div>
            <div class="sa-kpi-val">{{ $n($kpi['ecritures']) }}</div>
            <div class="sa-kpi-bas"><b>{{ $n($kpi['actions']) }}</b> actions au journal</div></div>
        <div class="sa-kpi sa-c-orange"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-moon"></i></span><span class="sa-kpi-lib">Entreprises en sommeil</span></div>
            <div class="sa-kpi-val">{{ $n($kpi['en_sommeil']) }}</div>
            <div class="sa-kpi-bas">Aucune saisie depuis 30 jours</div></div>
    </div>

    <div class="sa-ligne">
        <div style="display:flex; flex-direction:column; gap:18px; min-width:0;">
            <div class="sa-carte flush">
                <div class="sa-carte-tete"><div><h3>Par entreprise</h3><p>Ce que chaque entreprise a fait sur la période. Cliquez sur un nom pour ne suivre qu'elle.</p></div></div>
                <div class="sa-table-zone">
                <table class="sa-table">
                    <thead><tr><th>Entreprise</th><th class="d">Écritures</th><th class="d">Actions</th><th class="d">Personnes</th><th>Dernière activité</th><th></th></tr></thead>
                    <tbody>
                    @forelse($parEntreprise as $l)
                        @php $sommeil = !$l->derniere || $l->derniere->lt(now()->subDays(30)); @endphp
                        <tr>
                            <td><a class="sa-nom" href="{{ $lien(['entreprise' => $l->id]) }}">{{ $l->nom }}<small>{{ $l->type }}</small></a></td>
                            <td class="d">{{ $n($l->ecritures) }}</td>
                            <td class="d">{{ $n($l->actions) }}</td>
                            <td class="d">{{ $n($l->personnes) }}</td>
                            <td>{{ $quand($l->derniere) }}</td>
                            <td class="d">@if($sommeil)<span class="sa-badge orange">En sommeil</span>@elseif($l->ecritures + $l->actions > 0)<span class="sa-badge vert">Active</span>@else<span class="sa-badge">Calme</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="sa-vide"><i class="fa-solid fa-building"></i>Aucune entreprise.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            <div class="sa-carte flush">
                <div class="sa-carte-tete"><div><h3>Par utilisateur</h3><p>Les personnes les plus actives sur la période.</p></div></div>
                <div class="sa-table-zone">
                <table class="sa-table">
                    <thead><tr><th>Utilisateur</th><th>Entreprise</th><th class="d">Écritures</th><th class="d">Actions</th><th>Dernière activité</th></tr></thead>
                    <tbody>
                    @forelse($parUtilisateur as $l)
                        <tr>
                            <td><a class="sa-nom" href="{{ $lien(['utilisateur' => $l->id]) }}">{{ $l->nom }}<small>{{ $l->role }}</small></a></td>
                            <td>{{ $nomsEntreprises[$l->company_id] ?? '—' }}@if($l->entreprises > 1)<small>et {{ $l->entreprises - 1 }} autre(s)</small>@endif</td>
                            <td class="d">{{ $n($l->ecritures) }}</td>
                            <td class="d">{{ $n($l->actions) }}</td>
                            <td>{{ $quand($l->derniere) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="sa-vide"><i class="fa-solid fa-user-clock"></i>Aucune activité d'utilisateur sur la période.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <div class="sa-carte">
            <div class="sa-carte-tete"><div><h3>Fil d'activité</h3><p>Les 50 dernières actions, en clair.</p></div></div>
            <div class="ap-fil">
            @forelse($fil as $jour => $evenements)
                <div class="sa-jour">{{ \App\Services\Gouvernance\JournalLisible::jour($evenements->first()['date']) }}</div>
                @foreach($evenements as $e)
                    <div class="sa-evt">
                        <span class="sa-evt-av {{ $e['couleur'] }}">{{ $e['initiales'] }}</span>
                        <div class="sa-evt-texte"><b>{{ $e['auteur'] }}</b> {{ $e['phrase'] }}
                            <small>@if($e['company_id'])<a class="ap-entreprise-evt" href="{{ $lien(['entreprise' => $e['company_id']]) }}">{{ $nomsEntreprises[$e['company_id']] ?? 'Entreprise supprimée' }}</a> · @endif{{ $e['action'] }} · {{ $e['type'] }}</small>
                        </div>
                        <span class="sa-evt-heure">{{ $e['heure'] }}</span>
                    </div>
                @endforeach
            @empty
                <div class="sa-vide"><i class="fa-solid fa-clock-rotate-left"></i><strong>Rien à afficher</strong>Aucune action enregistrée sur la période.</div>
            @endforelse
            </div>
        </div>
    </div>

@else
    {{-- ═══════════════════════ PERFORMANCE ═══════════════════════ --}}
    @if(!$perfKpi)
        <div class="sa-carte"><div class="sa-vide"><i class="fa-solid fa-gauge-high"></i>
            <strong>{{ $mesures ? 'Pas encore de mesure sur cette période' : 'La mesure n\'est pas encore installée' }}</strong>
            {{ $mesures ? 'Chaque page ouverte et chaque action d\'une personne connectée est chronométrée automatiquement. Les résultats apparaîtront ici dès les premières utilisations.' : 'Lancez la migration de la base (table mesures_performance) pour démarrer le chronométrage.' }}
        </div></div>
    @else
        <div class="sa-kpis cinq">
            <div class="sa-kpi sa-c-bleu"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-bolt"></i></span><span class="sa-kpi-lib">Requêtes mesurées</span></div>
                <div class="sa-kpi-val">{{ $n($perfKpi['requetes']) }}</div><div class="sa-kpi-bas">Pages et actions des personnes connectées</div></div>
            <div class="sa-kpi sa-c-vert"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-stopwatch"></i></span><span class="sa-kpi-lib">Temps moyen</span></div>
                <div class="sa-kpi-val">{{ $duree($perfKpi['moyenne']) }}</div><div class="sa-kpi-bas">Pages <b>{{ $duree($perfKpi['moy_pages']) }}</b> · actions <b>{{ $duree($perfKpi['moy_actions']) }}</b></div></div>
            <div class="sa-kpi sa-c-violet"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-chart-simple"></i></span><span class="sa-kpi-lib">95 % des requêtes</span></div>
                <div class="sa-kpi-val">{{ $perfKpi['p95'] }}</div><div class="sa-kpi-bas">Estimation par tranches de durée</div></div>
            <div class="sa-kpi sa-c-orange"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-hourglass-half"></i></span><span class="sa-kpi-lib">Requêtes lentes</span></div>
                <div class="sa-kpi-val">{{ number_format($perfKpi['lentes'], 1, ',', ' ') }} <small>%</small></div><div class="sa-kpi-bas">Plus d'une seconde · pire : <b>{{ $duree($perfKpi['max']) }}</b></div></div>
            <div class="sa-kpi sa-c-rouge"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-bug"></i></span><span class="sa-kpi-lib">Erreurs serveur</span></div>
                <div class="sa-kpi-val">{{ $n($perfKpi['erreurs']) }}</div><div class="sa-kpi-bas">Réponses en erreur (500)</div></div>
        </div>

        @if($parJour->count() > 1)
            @php
                $maxJour = max(1, $parJour->max('moyenne'));
                $listeJours = collect(range($jours - 1, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
            @endphp
            <div class="sa-carte">
                <div class="sa-carte-tete"><div><h3>Temps moyen jour par jour</h3><p>Une montée soudaine signale une page devenue lente ou un serveur chargé.</p></div></div>
                <div class="sa-frise">
                    @foreach($listeJours as $j)
                        @php $l = $parJour->get($j); @endphp
                        <div class="sa-frise-col {{ $l ? '' : 'vide' }}" title="{{ \Carbon\Carbon::parse($j)->format('d/m') }} : {{ $l ? $duree($l->moyenne) . ' (' . $n($l->nb) . ' requêtes)' : 'aucune mesure' }}">
                            <div style="height:{{ $l ? max(3, round($l->moyenne / $maxJour * 100)) : 2 }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="sa-frise-axe"><span>{{ \Carbon\Carbon::parse($listeJours->first())->format('d/m') }}</span><span>Aujourd'hui</span></div>
            </div>
        @endif

        <div class="sa-carte flush">
            <div class="sa-carte-tete"><div><h3>Pages et actions les plus lentes</h3><p>Classées par temps moyen. « Page » : écran ouvert ; « Action » : enregistrement, recherche ou appel en arrière-plan.</p></div></div>
            <div class="sa-table-zone">
            <table class="sa-table">
                <thead><tr><th>Page ou action</th><th>Type</th><th class="d">Requêtes</th><th class="d">Moyenne</th><th class="d">95 %</th><th class="d">Pire</th><th class="d">Lentes</th><th class="d">Erreurs</th></tr></thead>
                <tbody>
                @foreach($lentes as $l)
                    <tr>
                        <td><span class="sa-nom">{{ $l->libelle }}</span><div class="ap-route">{{ $l->route }}</div></td>
                        <td><span class="ap-type {{ $l->type }}">{{ $l->type === 'page' ? 'Page' : 'Action' }}</span></td>
                        <td class="d">{{ $n($l->nb) }}</td>
                        <td class="d"><span class="ap-temps {{ $couleurDuree($l->moyenne) }}">{{ $duree($l->moyenne) }}</span></td>
                        <td class="d">{{ $l->p95 }}</td>
                        <td class="d">{{ $duree($l->max_ms) }}</td>
                        <td class="d">{{ number_format($l->lentes, 0, ',', ' ') }} %</td>
                        <td class="d">{{ $l->erreurs ? $n($l->erreurs) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <div class="sa-ligne egale">
            <div class="sa-carte flush">
                <div class="sa-carte-tete"><div><h3>Par entreprise</h3><p>Une entreprise lente a souvent beaucoup de données ou un usage intensif.</p></div></div>
                <div class="sa-table-zone">
                <table class="sa-table">
                    <thead><tr><th>Entreprise</th><th class="d">Requêtes</th><th class="d">Moyenne</th><th class="d">95 %</th><th class="d">Pire</th></tr></thead>
                    <tbody>
                    @foreach($perfEntreprises as $l)
                        <tr>
                            <td>@if($l->company_id)<a class="sa-nom" href="{{ $lien(['entreprise' => $l->company_id]) }}">{{ $nomsEntreprises[$l->company_id] ?? 'Entreprise supprimée' }}</a>@else<span class="sa-nom">Hors entreprise<small>Espace Super Admin, cabinet…</small></span>@endif</td>
                            <td class="d">{{ $n($l->nb) }}</td>
                            <td class="d"><span class="ap-temps {{ $couleurDuree($l->moyenne) }}">{{ $duree($l->moyenne) }}</span></td>
                            <td class="d">{{ $l->p95 }}</td>
                            <td class="d">{{ $duree($l->max_ms) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </div>
            <div class="sa-carte flush">
                <div class="sa-carte-tete"><div><h3>Par utilisateur</h3><p>Le temps ressenti par chaque personne.</p></div></div>
                <div class="sa-table-zone">
                <table class="sa-table">
                    <thead><tr><th>Utilisateur</th><th class="d">Requêtes</th><th class="d">Moyenne</th><th class="d">95 %</th><th class="d">Pire</th></tr></thead>
                    <tbody>
                    @foreach($perfUtilisateurs as $l)
                        <tr>
                            <td><a class="sa-nom" href="{{ $lien(['utilisateur' => $l->user_id]) }}">{{ $nomsUtilisateurs[$l->user_id] ?? 'Utilisateur supprimé' }}<small>{{ $nomsEntreprises[$l->company_id] ?? 'Hors entreprise' }}</small></a></td>
                            <td class="d">{{ $n($l->nb) }}</td>
                            <td class="d"><span class="ap-temps {{ $couleurDuree($l->moyenne) }}">{{ $duree($l->moyenne) }}</span></td>
                            <td class="d">{{ $l->p95 }}</td>
                            <td class="d">{{ $duree($l->max_ms) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <p class="sa-sous-titre" style="margin:0"><i class="fa-solid fa-circle-info me-1"></i>Mesures conservées {{ \App\Services\Superadmin\MesuresPerformance::CONSERVATION_JOURS }} jours, agrégées par jour, page, entreprise et utilisateur. Le temps compté va de la réception de la demande à la réponse du serveur (hors affichage dans le navigateur).</p>
    @endif
@endif

@endsection
