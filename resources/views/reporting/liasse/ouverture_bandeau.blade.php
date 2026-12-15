{{-- Colonne N-1 sans exercice précédent : bandeau d'une ligne sous la barre de la liasse
     (titre, résumé, Oui / Non), détails dans un dépliant qui ne pousse pas les pages.
     « Masquer » le réduit à une pastille de la barre ; le choix est retenu par entreprise et par exercice.
     Variables : $d (dossier), $regime. --}}
@php
    $n1 = $d['n1'];
    $an = $n1['an'];
    $rec = $n1['reconstruction'];
    $fmtO = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $urlImport = \App\Http\Controllers\Reporting\LiasseFiscaleController::urlImport();
    $prec = $d['precedent'];
    $peutReconstruire = auth()->check() && auth()->user()->hasPermission('liasse.ouverture.reconstruire');
    $lecture = '<div class="lqo-lecture"><i class="fas fa-lock"></i><span>Reconstruction réservée aux utilisateurs habilités. Demandez à votre administrateur.</span></div>';
    $reconstruit = $n1['etat'] === 'reconstruit';
@endphp
<div class="lqo-bandeau {{ $reconstruit ? 'ok' : '' }} {{ $reconstruit && !$n1['a_jour'] ? 'perime' : '' }}" data-lqo data-lqo-bandeau id="lqoBandeau">
    <i class="fas {{ $reconstruit ? ($n1['a_jour'] ? 'fa-clock-rotate-left' : 'fa-triangle-exclamation') : 'fa-circle-exclamation' }} lqo-b-icone"></i>
    @if($reconstruit)
        <b class="lqo-b-titre">N-1 reconstruit à partir des à-nouveaux le {{ $rec['le']->format('d/m/Y à H:i') }}</b>
        <span class="lqo-b-resume">
            @if(!$n1['a_jour'])<b class="lqo-b-alerte">À-nouveaux modifiés depuis : relancez.</b>@endif
            Total bilan N-1 {{ $fmtO($rec['total_bilan']) }} · trésorerie d'ouverture {{ $fmtO($rec['tresorerie']) }}
        </span>
        @if($peutReconstruire)
            <button type="button" class="lqo-btn plein" data-lqo-oui data-lqo-libelle="Relancer"><i class="fas fa-rotate"></i> Relancer la reconstruction</button>
        @endif
    @else
        <b class="lqo-b-titre">Exercice N-1 absent</b>
        <span class="lqo-b-resume">colonne N-1 et trésorerie d'ouverture à zéro.</span>
        <span class="lqo-b-question" data-lqo-question>
            Reconstruire l'ouverture à partir des à-nouveaux ?
            @if($peutReconstruire)
                <button type="button" class="lqo-btn plein" data-lqo-oui><i class="fas fa-check"></i> Oui</button>
                <button type="button" class="lqo-btn" data-lqo-non><i class="fas fa-xmark"></i> Non</button>
            @endif
        </span>
        <span class="lqo-b-question" data-lqo-reponse-non hidden>
            Importez la balance (ou les à-nouveaux) des exercices précédents
            <a class="lqo-btn plein" href="{{ $urlImport }}"><i class="fas fa-file-import"></i> Importer</a>
            <button type="button" class="lqo-btn" data-lqo-retour><i class="fas fa-arrow-left"></i> Revenir</button>
        </span>
    @endif
    <details class="lqo-details">
        <summary>Détails</summary>
        <div class="lqo-pop">
            @if($reconstruit)
                @if(!$n1['a_jour'])
                    <p class="lqo-alerte"><b>Les à-nouveaux ont changé depuis cette reconstruction.</b> Relancez-la pour mettre la colonne N-1 à jour.</p>
                @endif
                <ul class="lqo-chiffres">
                    <li><span>Écritures lues</span><b>{{ $rec['nb_ecritures'] }}</b>@if($rec['journaux'])<em>journal {{ implode(', ', $rec['journaux']) }}</em>@endif</li>
                    <li><span>Total du bilan N-1</span><b>{{ $fmtO($rec['total_bilan']) }}</b></li>
                    <li><span>Trésorerie d'ouverture{{ $regime === 'smt' ? '' : ' (ZA)' }}</span><b>{{ $fmtO($rec['tresorerie']) }}</b></li>
                </ul>
                @if($rec['auteur'])<p>Reconstruit par {{ $rec['auteur'] }}.</p>@endif
                <p class="lqo-limite"><i class="fas fa-circle-info"></i> Les à-nouveaux reprennent le bilan de clôture N-1 <b>après affectation du résultat</b> : le résultat N-1 figure dans les réserves ou le report à nouveau, et le compte de résultat N-1 reste vide.</p>
                @if($peutReconstruire)
                    <form method="POST" action="{{ route('reporting.liasse.ouverture.annuler', $regime) }}" onsubmit="return confirm('Annuler la reconstruction ? La colonne N-1 et la trésorerie d\'ouverture du TFT redeviendront vides.')">
                        @csrf @method('DELETE')
                        <button class="lqo-btn"><i class="fas fa-xmark"></i> Annuler la reconstruction</button>
                    </form>
                @else
                    {!! $lecture !!}
                @endif
            @else
                <p>
                    @if($prec)L'exercice précédent ({{ $prec->intitule }}) ne contient aucune écriture.@else L'exercice précédent n'existe pas dans ComptaFlow.@endif
                    Le bilan N-1, la trésorerie au 1er janvier du TFT (ligne ZA) et les variations du BFR partent donc de zéro : le TFT ne reflète pas la trésorerie réelle d'ouverture.
                </p>
                <div class="lqo-info">
                    @if(!$n1['disponible'])
                        <i class="fas fa-triangle-exclamation"></i> La reconstruction n'est pas encore installée (migration à exécuter).
                    @elseif($an['nb_ecritures'] === 0)
                        <i class="fas fa-triangle-exclamation"></i> Aucune écriture d'à-nouveaux trouvée dans l'exercice (journal RAN ou écritures « report à nouveau ») : la reconstruction sera refusée.
                    @elseif(!$an['exploitables'])
                        <i class="fas fa-triangle-exclamation"></i> {{ $an['nb_ecritures'] }} écriture(s) d'à-nouveaux, mais déséquilibrées (débit {{ $fmtO($an['debit']) }}, crédit {{ $fmtO($an['credit']) }}) : la reconstruction sera refusée.
                    @else
                        <i class="fas fa-check"></i> {{ $an['nb_ecritures'] }} écriture(s) d'à-nouveaux{{ $an['journaux'] ? ' (journal ' . implode(', ', $an['journaux']) . ')' : '' }}, équilibrées : {{ $fmtO($an['debit']) }} FCFA. Trésorerie d'ouverture qu'elles donnent : {{ $fmtO($an['tresorerie']) }} FCFA.
                    @endif
                </div>
                @unless($peutReconstruire){!! $lecture !!}@endunless
                <p>Si vous répondez « Non » : importez les écritures de l'exercice précédent, ou ses à-nouveaux dans le journal RAN de l'exercice ; la colonne N-1 et la trésorerie d'ouverture du TFT seront alors calculées sans reconstruction.</p>
                <p class="lqo-limite"><i class="fas fa-circle-info"></i> Les à-nouveaux reprennent le bilan de clôture N-1 après affectation du résultat : la colonne N-1 du bilan et la trésorerie d'ouverture seront reconstruites, pas le compte de résultat N-1.</p>
            @endif
        </div>
    </details>
    <button type="button" class="lqo-b-masquer" data-lqo-masquer title="Réduire à une pastille dans la barre"><i class="fas fa-eye-slash"></i> Masquer</button>
</div>
@if(session('ouverture_refus'))
    <div class="lqo-b-refus"><b>Reconstruction refusée.</b> {{ session('ouverture_refus') }}</div>
@endif
