@extends('superadmin.layout', [
    'titre' => 'Tableau de bord <span class="text-gradient">plateforme</span>',
])

@php
    $n = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $quand = function ($d) {
        if (!$d) return 'Jamais';
        if ($d->isToday()) return "Aujourd'hui";
        if ($d->isYesterday()) return 'Hier';
        return $d->locale('fr')->diffForHumans();
    };
    $variation = $ecrituresMoisPrec > 0 ? round(($ecrituresMois - $ecrituresMoisPrec) / $ecrituresMoisPrec * 100) : null;
    $tauxUsage = $entreprises['total'] ? round($utilisatrices->count() / $entreprises['total'] * 100) : 0;
    $jours = collect(range(29, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
    $maxFrise = max(1, collect($frise)->max('entreprises') ?? 0);
    $routeAbonnements = \Illuminate\Support\Facades\Route::has('superadmin.abonnements.index') ? route('superadmin.abonnements.index') : (\Illuminate\Support\Facades\Route::has('superadmin.honoraires') ? route('superadmin.honoraires') : null);
    $routeEntreprises = \Illuminate\Support\Facades\Route::has('superadmin.entities') ? route('superadmin.entities') : null;
    $routeApplications = \Illuminate\Support\Facades\Route::has('superadmin.applications.index') ? route('superadmin.applications.index') : (\Illuminate\Support\Facades\Route::has('superadmin.liaison_compta.maison') ? route('superadmin.liaison_compta.maison') : null);
@endphp

@push('styles')
<style>
.db-repartition { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-top:4px; }
.content-wrapper .db-repartition > * { width:auto !important; }
.db-bloc { background:#f8fafc; border:1px solid #eef2f7; border-radius:12px; padding:10px 12px; }
.db-bloc span { display:block; font-size:11.5px; color:#64748b; font-weight:600; }
.db-bloc strong { font-size:19px; font-weight:800; color:#0f172a; }
.db-alerte { display:grid; grid-template-columns:34px minmax(0,1fr); gap:10px; align-items:start; padding:10px 0; border-bottom:1px solid #f1f5f9; }
.db-alerte:last-child { border-bottom:0; }
.db-alerte .ico { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; font-size:14px; }
.db-alerte .ico.rouge { background:#fef2f2; color:#dc2626; } .db-alerte .ico.orange { background:#fffbeb; color:#d97706; }
.db-alerte b { font-size:13px; color:#0f172a; display:block; }
.db-alerte small { font-size:12px; color:#64748b; }
.db-ok { display:flex; gap:10px; align-items:center; color:#047857; font-weight:700; font-size:13px; background:#ecfdf5; border-radius:12px; padding:12px 14px; }
.db-liste { list-style:none; margin:0; padding:0; }
.db-liste li { display:flex; justify-content:space-between; gap:10px; padding:7px 0; border-bottom:1px solid #f1f5f9; font-size:12.8px; }
.db-liste li:last-child { border-bottom:0; }
.db-liste li span { color:#334155; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.db-liste li em { font-style:normal; color:#64748b; white-space:nowrap; font-size:12px; }
.db-mini { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.content-wrapper .db-mini > * { width:auto !important; }
.db-legende { display:flex; gap:14px; font-size:11.5px; color:#64748b; }
.content-wrapper .db-legende > * { width:auto !important; }
</style>
@endpush

@section('contenu')

<div class="sa-bandeau">
    <div>
        <div class="sa-bandeau-sur">Situation de la plateforme</div>
        <div class="sa-bandeau-texte">{{ $utilisatrices->count() }} entreprise{{ $utilisatrices->count() > 1 ? 's' : '' }} sur {{ $entreprises['total'] }} ont saisi ce mois-ci</div>
        <div class="sa-bandeau-sous">Au {{ now()->locale('fr')->translatedFormat('j F Y') }} · {{ $n($ecrituresMois) }} lignes d'écriture depuis le 1er du mois
            @if($variation !== null) · {{ $variation >= 0 ? '+' : '' }}{{ $variation }} % par rapport au mois dernier @endif</div>
    </div>
    <div class="sa-bandeau-chiffres">
        <div class="sa-bandeau-chiffre"><span>Taux d'usage</span><strong>{{ $tauxUsage }} %</strong></div>
        <div class="sa-bandeau-chiffre"><span>Utilisateurs</span><strong>{{ $n($utilisateurs['total']) }}</strong></div>
    </div>
</div>

{{-- KPI de la plateforme --}}
<div class="sa-kpis">
    <a class="sa-kpi sa-c-bleu" @if($routeEntreprises) href="{{ $routeEntreprises }}" @endif>
        <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-building"></i></span><span class="sa-kpi-lib">Entreprises clientes</span></div>
        <div class="sa-kpi-val">{{ $n($entreprises['total']) }}</div>
        <div class="sa-kpi-bas"><span><b>{{ $n($entreprises['cabinets']) }}</b> cabinet(s)</span><span><b>{{ $n($entreprises['nouvelles_mois']) }}</b> nouvelle(s) ce mois</span></div>
    </a>
    <a class="sa-kpi sa-c-vert" @if($routeAbonnements) href="{{ $routeAbonnements }}" @endif>
        <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-file-signature"></i></span><span class="sa-kpi-lib">Abonnements actifs</span></div>
        @if($abonnements)
            <div class="sa-kpi-val">{{ $n($abonnements['actifs']) }} <small>/ {{ $n($abonnements['total']) }}</small></div>
            <div class="sa-kpi-bas"><span><b>{{ $abonnements['expirent']->count() }}</b> expirent sous 30 j</span><span><b>{{ $abonnements['expires']->count() }}</b> expiré(s)</span></div>
        @else
            <div class="sa-kpi-val">—</div><div class="sa-kpi-bas">Aucun suivi d'abonnement</div>
        @endif
    </a>
    <a class="sa-kpi sa-c-violet" href="{{ route('superadmin.activite') }}">
        <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-users"></i></span><span class="sa-kpi-lib">Utilisateurs actifs (30 j)</span></div>
        <div class="sa-kpi-val">{{ $n($utilisateurs['actifs_30j']) }} <small>/ {{ $n($utilisateurs['total']) }}</small></div>
        <div class="sa-kpi-bas"><span><b>{{ $n($utilisateurs['en_ligne']) }}</b> en ligne</span><span><b>{{ $n($utilisateurs['nouveaux_mois']) }}</b> nouveau(x) ce mois</span></div>
    </a>
    <a class="sa-kpi sa-c-orange" href="{{ route('superadmin.activite') }}">
        <div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-moon"></i></span><span class="sa-kpi-lib">Entreprises en sommeil</span></div>
        <div class="sa-kpi-val">{{ $n($enSommeil->count()) }}</div>
        <div class="sa-kpi-bas">Aucune activité depuis 30 jours</div>
    </a>
</div>

<div class="sa-ligne">
    {{-- Usage --}}
    <div class="sa-carte">
        <div class="sa-carte-tete">
            <div><h3>Entreprises qui travaillent, jour par jour</h3><p>Nombre d'entreprises ayant saisi au moins une écriture, sur 30 jours.</p></div>
            <a class="sa-lien" href="{{ route('superadmin.activite') }}">Voir l'activité détaillée →</a>
        </div>
        <div class="sa-frise">
            @foreach($jours as $j)
                @php $f = $frise[$j] ?? null; @endphp
                <div class="sa-frise-col {{ $f ? '' : 'vide' }}" title="{{ \Carbon\Carbon::parse($j)->locale('fr')->translatedFormat('l j F') }} : {{ $f ? $f['entreprises'] . ' entreprise(s), ' . $f['ecritures'] . ' ligne(s)' : 'aucune saisie' }}">
                    <div style="height:{{ $f ? max(4, round($f['entreprises'] / $maxFrise * 100)) : 2 }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="sa-frise-axe"><span>{{ \Carbon\Carbon::parse($jours->first())->format('d/m') }}</span><span>Aujourd'hui</span></div>

        <div class="sa-carte-tete" style="margin-top:18px"><div><h3>Les plus actives ce mois-ci</h3><p>Lignes d'écriture saisies depuis le 1er du mois.</p></div></div>
        @php $maxUsage = max(1, $utilisatrices->max('mois') ?? 0); @endphp
        @forelse($utilisatrices->take(8) as $u)
            <div class="sa-barre-ligne">
                <div class="sa-barre-lib"><span>{{ $u->nom }} <small style="color:#94a3b8;font-weight:500">· {{ $u->type }}</small></span><strong>{{ $n($u->mois) }}</strong></div>
                <div class="sa-barre"><div style="width:{{ max(2, round($u->mois / $maxUsage * 100)) }}%"></div></div>
            </div>
        @empty
            <div class="sa-vide"><i class="fa-solid fa-pen-to-square"></i>Aucune saisie depuis le début du mois.</div>
        @endforelse
    </div>

    {{-- Points d'attention --}}
    <div style="display:flex; flex-direction:column; gap:18px; min-width:0;">
        <div class="sa-carte">
            <div class="sa-carte-tete"><div><h3>Points d'attention</h3><p>Ce qui demande une action de votre part.</p></div></div>
            @forelse($alertes as [$teinte, $ico, $titre, $texte])
                <div class="db-alerte"><span class="ico {{ $teinte }}"><i class="fa-solid {{ $ico }}"></i></span><div><b>{{ $titre }}</b><small>{{ $texte }}</small></div></div>
            @empty
                <div class="db-ok"><i class="fa-solid fa-circle-check"></i>Rien à signaler : la plateforme est en ordre.</div>
            @endforelse
        </div>

        <div class="sa-carte">
            <div class="sa-carte-tete"><div><h3>Composition du parc</h3><p>Qui utilise ComptaFlow.</p></div></div>
            <div class="db-repartition">
                <div class="db-bloc"><span>Dossiers de cabinet</span><strong>{{ $n($entreprises['dossiers_cabinet']) }}</strong></div>
                <div class="db-bloc"><span>Entreprises indépendantes</span><strong>{{ $n($entreprises['independantes']) }}</strong></div>
                <div class="db-bloc"><span>Sous-entités</span><strong>{{ $n($entreprises['sous_entites']) }}</strong></div>
            </div>
            <div style="margin-top:14px">
                @php $maxPack = max(1, $packs->max() ?? 0); @endphp
                @foreach($packs as $pack => $nb)
                    <div class="sa-barre-ligne">
                        <div class="sa-barre-lib"><span>Forfait {{ $pack }}</span><strong>{{ $nb }}</strong></div>
                        <div class="sa-barre vert"><div style="width:{{ round($nb / $maxPack * 100) }}%"></div></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="sa-ligne trois">
    {{-- Abonnements --}}
    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Abonnements à surveiller</h3><p>Échéances des 30 prochains jours et abonnements expirés.</p></div>
            @if($routeAbonnements)<a class="sa-lien" href="{{ $routeAbonnements }}">Gérer →</a>@endif</div>
        @if(!$abonnements)
            <div class="sa-vide"><i class="fa-solid fa-file-signature"></i>Le suivi des abonnements n'est pas encore en place.</div>
        @elseif($abonnements['expirent']->isEmpty() && $abonnements['expires']->isEmpty())
            <div class="db-ok"><i class="fa-solid fa-circle-check"></i>Aucune échéance proche.</div>
        @else
            <ul class="db-liste">
                @foreach($abonnements['expirent']->take(5) as $s)
                    <li><span>{{ $s->nom ?? ($nomsEntreprises[$s->company_id] ?? 'Entreprise supprimée') }} · {{ $s->offre ?? $s->app_name }}</span><em><span class="sa-badge orange">{{ \Carbon\Carbon::parse($s->date_fin)->format('d/m/Y') }}</span></em></li>
                @endforeach
                @foreach($abonnements['expires']->take(5) as $s)
                    <li><span>{{ $s->nom ?? ($nomsEntreprises[$s->company_id] ?? 'Entreprise supprimée') }} · {{ $s->offre ?? $s->app_name }}</span><em><span class="sa-badge rouge">{{ $s->date_fin ? 'Expiré le ' . \Carbon\Carbon::parse($s->date_fin)->format('d/m/Y') : 'Bloqué' }}</span></em></li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- En sommeil --}}
    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Sans activité depuis 30 jours</h3><p>Clients à relancer ou comptes à fermer.</p></div></div>
        @forelse($enSommeil->take(7) as $u)
            @if($loop->first)<ul class="db-liste">@endif
            <li><span>{{ $u->nom }}</span><em>{{ $u->derniere ? 'Dernière activité ' . $quand($u->derniere) : 'Jamais utilisée' }}</em></li>
            @if($loop->last)</ul>@endif
        @empty
            <div class="db-ok"><i class="fa-solid fa-circle-check"></i>Toutes les entreprises ont travaillé récemment.</div>
        @endforelse
        @if($enSommeil->count() > 7)<div style="margin-top:8px"><a class="sa-lien" href="{{ route('superadmin.activite') }}">Et {{ $enSommeil->count() - 7 }} autre(s) →</a></div>@endif
    </div>

    {{-- Utilisateurs --}}
    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Utilisateurs</h3><p>Comptes des entreprises clientes.</p></div>
            @if(\Illuminate\Support\Facades\Route::has('superadmin.users'))<a class="sa-lien" href="{{ route('superadmin.users') }}">Voir →</a>@endif</div>
        <div class="db-mini">
            <div class="db-bloc"><span>Administrateurs</span><strong>{{ $n($utilisateurs['admins']) }}</strong></div>
            <div class="db-bloc"><span>Comptables</span><strong>{{ $n($utilisateurs['comptables']) }}</strong></div>
            <div class="db-bloc"><span>Autres profils</span><strong>{{ $n($utilisateurs['autres']) }}</strong></div>
            <div class="db-bloc"><span>Bloqués</span><strong>{{ $n($utilisateurs['bloques']) }}</strong></div>
        </div>
        <div class="sa-kpi-bas" style="margin-top:10px">{{ $utilisateurs['super_admins'] }} compte(s) super admin, non comptés ici.</div>
    </div>
</div>

<div class="sa-ligne egale">
    {{-- IA --}}
    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Intelligence artificielle ce mois-ci</h3><p>Chat, scan et scan par lot de toutes les entreprises.</p></div>
            <a class="sa-lien" href="{{ \Illuminate\Support\Facades\Route::has('superadmin.configuration') ? route('superadmin.configuration', ['onglet' => 'ia']) : route('superadmin.ia.index') }}">Régler →</a></div>
        @if(!$ia)
            <div class="sa-vide"><i class="fa-solid fa-robot"></i>Le journal de l'IA n'est pas disponible.</div>
        @else
            <div class="db-repartition">
                <div class="db-bloc"><span>Appels</span><strong>{{ $n($ia['appels']) }}</strong></div>
                <div class="db-bloc"><span>Coût estimé</span><strong>{{ $ia['cout'] !== null ? $n($ia['cout']) . ' F' : '—' }}</strong></div>
                <div class="db-bloc"><span>Jetons</span><strong>{{ $ia['jetons'] >= 1e6 ? number_format($ia['jetons'] / 1e6, 1, ',', ' ') . ' M' : $n($ia['jetons']) }}</strong></div>
            </div>
            <ul class="db-liste" style="margin-top:10px">
                <li><span>Entreprises qui l'ont utilisée ce mois</span><em><b>{{ $ia['entreprises_utilisatrices'] }}</b>@if($ia['entreprises_activees'] !== null) / {{ $ia['entreprises_activees'] }} activée(s)@endif</em></li>
                @if($ia['modeles'] !== null)<li><span>Modèles disponibles</span><em><b>{{ $ia['modeles'] }}</b></em></li>@endif
                <li><span>Appels en échec</span><em>@if($ia['erreurs'])<span class="sa-badge rouge">{{ $ia['erreurs'] }}</span>@else<span class="sa-badge vert">Aucun</span>@endif</em></li>
            </ul>
        @endif
    </div>

    {{-- Liaisons --}}
    <div class="sa-carte">
        <div class="sa-carte-tete"><div><h3>Liaisons avec les autres applications</h3><p>SELFLOW et applications partenaires.</p></div>
            @if($routeApplications)<a class="sa-lien" href="{{ $routeApplications }}">Gérer →</a>@endif</div>
        <div class="db-repartition">
            <div class="db-bloc"><span>Liées à SELFLOW</span><strong>{{ $n($liaisons['selflow']) }}</strong></div>
            <div class="db-bloc"><span>Applications actives</span><strong>{{ $n($liaisons['applications']) }}</strong></div>
            <div class="db-bloc"><span>Entreprises liées</span><strong>{{ $n($liaisons['entreprises_liees']) }}</strong></div>
        </div>
        @if($liaisons['appels_7j'] !== null)
            <ul class="db-liste" style="margin-top:10px">
                <li><span>Appels reçus des applications (7 jours)</span><em><b>{{ $n($liaisons['appels_7j']) }}</b></em></li>
                <li><span>Appels refusés ou en erreur</span><em>@if($liaisons['erreurs_7j'])<span class="sa-badge rouge">{{ $liaisons['erreurs_7j'] }}</span>@else<span class="sa-badge vert">Aucun</span>@endif</em></li>
            </ul>
        @endif
    </div>
</div>

@endsection
