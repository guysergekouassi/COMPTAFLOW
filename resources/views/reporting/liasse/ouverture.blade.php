{{-- Colonne N-1 sans exercice précédent : encadré court au-dessus du TFT / de la note 7
     (le bandeau de la barre, ouverture_bandeau, porte les détails). Variables : $d (dossier), $regime. --}}
@php
    $n1 = $d['n1'];
    $an = $n1['an'];
    $rec = $n1['reconstruction'];
    $fmtO = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $urlImport = \App\Http\Controllers\Reporting\LiasseFiscaleController::urlImport();
    // Lancer, relancer, annuler : habilitation dédiée (l'administrateur l'a d'office).
    $peutReconstruire = auth()->check() && auth()->user()->hasPermission('liasse.ouverture.reconstruire');
    $lecture = '<div class="lqo-lecture"><i class="fas fa-lock"></i><span>Reconstruction réservée aux utilisateurs habilités. Demandez à votre administrateur.</span></div>';
@endphp
@if($n1['etat'] === 'reconstruit')
    <div class="lqo ok compact {{ $n1['a_jour'] ? '' : 'perime' }}" data-lqo>
        <div class="lqo-icone"><i class="fas {{ $n1['a_jour'] ? 'fa-clock-rotate-left' : 'fa-triangle-exclamation' }}"></i></div>
        <div class="lqo-corps">
            <div class="lqo-titre">N-1 reconstruit à partir des à-nouveaux le {{ $rec['le']->format('d/m/Y à H:i') }}</div>
            @if(!$n1['a_jour'])
                <p class="lqo-alerte"><b>Les à-nouveaux ont changé depuis cette reconstruction.</b> Relancez-la pour mettre la colonne N-1 à jour.</p>
            @endif
            <p>Trésorerie au 1er janvier (ZA) = {{ $fmtO($rec['tresorerie']) }} FCFA, tirée du bilan d'ouverture reconstruit ; variations du BFR calculées sur ce bilan. La colonne N-1 du TFT reste vide : le TFT N-1 ne se reconstruit pas.</p>
        </div>
    </div>
@elseif($n1['etat'] === 'absent')
    <div class="lqo compact" data-lqo>
        <div class="lqo-icone"><i class="fas fa-circle-exclamation"></i></div>
        <div class="lqo-corps">
            <div class="lqo-titre">Trésorerie au 1er janvier (ZA) à zéro : exercice N-1 absent</div>
            <div data-lqo-question>
                <div class="lqo-question">Reconstruire l'ouverture à partir des à-nouveaux ?</div>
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
                @if($peutReconstruire)
                    <div class="lqo-boutons">
                        <button type="button" class="lqo-btn plein" data-lqo-oui><i class="fas fa-check"></i> Oui</button>
                        <button type="button" class="lqo-btn" data-lqo-non><i class="fas fa-xmark"></i> Non</button>
                    </div>
                @else
                    {!! $lecture !!}
                @endif
            </div>
            <div class="lqo-non" data-lqo-reponse-non hidden>
                <div class="lqo-question"><i class="fas fa-file-import"></i> Importez la balance (ou les à-nouveaux) des exercices précédents</div>
                <p>Importez les écritures de l'exercice précédent, ou ses à-nouveaux dans le journal RAN de l'exercice : la colonne N-1 et la trésorerie d'ouverture du TFT seront alors calculées sans reconstruction.</p>
                <div class="lqo-boutons">
                    <a class="lqo-btn plein" href="{{ $urlImport }}"><i class="fas fa-file-import"></i> Importer la balance ou l'historique</a>
                    <button type="button" class="lqo-btn" data-lqo-retour><i class="fas fa-arrow-left"></i> Revenir à la question</button>
                </div>
            </div>
        </div>
    </div>
@endif
