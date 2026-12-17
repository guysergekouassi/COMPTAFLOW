{{-- Panneau des saisies de l'exercice (volet latéral, défilant) : notes et états à imprimer, fiches R1/R2,
     notes 2, 27B, 31, 37 et commentaires des notes. Tout est enregistré par exercice et par entreprise
     (liasse_data, page SAISIES) avec le bouton « Enregistrer ». --}}
@php
    $s = $d['saisies'];
    $j = function ($cle) use ($s) { $v = json_decode((string) ($s[$cle] ?? ''), true); return is_array($v) ? $v : []; };
    $act = $j('activites') ?: $d['activites'];
    $eff = $j('effectifs');
    $qual = \App\Services\Liasse\NotesLiasse::QUALIFICATIONS;
    $colsEff = ['nm' => 'Nationaux H', 'nf' => 'Nationaux F', 'rm' => 'Région H', 'rf' => 'Région F', 'hm' => 'Hors région H', 'hf' => 'Hors région F'];
    $n37 = ['reintegrer' => ['A réintégrer', 5], 'deduire' => ['A déduire', 5], 'deficits' => ['Déficits antérieurs', 2], 'differes' => ['Amortissements régulièrement différés', 2], 'a_differer' => ['Amortissements de l\'exercice à différer', 2]];
    $n2 = $d['notes']['2']['textes'] ?? [];
    $n2Titres = ['a' => 'A. Attestation de conformité', 'b' => 'B. Règles et méthodes comptables', 'c' => 'C. Dérogations aux principes comptables', 'd' => 'D. Informations complémentaires'];
    $notesCom = array_values(array_filter($d['notesImprimees'], fn ($c) => isset($d['notes'][$c]) && $d['notes'][$c]['type'] !== 'modele'));
    $sel = $d['selection'];
    $cleSel = 'selection_' . $regime;
    $notesRetenues = $sel['notes'] ?? $d['notesImprimees'];
    $dgiRetenus = $sel['dgi'] ?? $d['dgiRetenus'];
    $titresNotes = $regime === 'smt' ? \App\Services\Liasse\DossierLiasse::NOTES_SMT : \App\Services\Liasse\DossierLiasse::NOTES_SN;
    $onglets = ['selection' => 'Notes à imprimer', 'fiches' => 'Fiches R1 · R2', 'n2' => 'Note 2'];
    if ($regime === 'sn') { $onglets += ['n27b' => 'Effectifs', 'n37' => 'Impôt']; }
    $onglets['com'] = 'Commentaires';
    // Raccourcis : la fiche R4 et la fiche des états DGI, telles qu'imprimées, avec leurs cases A / N/A.
    $fiches = ['r4' => ['FICHE_R4', 'Fiche R4'], 'dgi' => ['NOTES_DGI', 'Notes DGI']];
    foreach ($fiches as $k => [$code, $t]) {
        $onglets[$k] = $t;
    }
    $pagesFiche = fn ($code) => array_values(array_filter($d['pages'], fn ($q) => $q['code'] === $code || str_starts_with($q['code'], $code . '_S')));
@endphp
<div class="offcanvas offcanvas-end lq-volet" tabindex="-1" id="lqSaisies" aria-labelledby="lqSaisiesTitre">
    <form method="POST" action="{{ route('reporting.liasse.donnees', $regime) }}" class="lq-volet-form">
        @csrf
        <input type="hidden" name="ancre" value="saisies-selection" id="lqAncre">
        <div class="offcanvas-header">
            <div>
                <h5 class="offcanvas-title" id="lqSaisiesTitre">Saisies de l'exercice</h5>
                <small>Ce qui ne vient pas de la comptabilité. Rien n'est enregistré avant « Enregistrer », sauf les cases A / N/A des onglets Fiche R4 et Notes DGI, enregistrées au clic.</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
        </div>
        <ul class="nav lq-onglets" role="tablist">
            @foreach($onglets as $k => $t)
                <li><button type="button" class="{{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#lqO-{{ $k }}" role="tab">{{ $t }}</button></li>
            @endforeach
        </ul>
        <div class="offcanvas-body tab-content">

        <div class="tab-pane fade show active" id="lqO-selection" role="tabpanel">
            <p class="lq-aide">Cochez les notes et états à joindre : seuls ceux-là sont imprimés, et cochés « A » dans la fiche R4 et la fiche des états DGI.</p>
            <div class="lq-modes">
                <label><input type="radio" name="champs[{{ $cleSel }}][mode]" value="auto" @checked(!$sel) data-sel-mode> Automatique : les notes qui ont des données</label>
                <label><input type="radio" name="champs[{{ $cleSel }}][mode]" value="perso" @checked($sel) data-sel-mode> Ma sélection</label>
            </div>
            <div class="lq-coches {{ $sel ? '' : 'auto' }}" id="lqCoches">
                <div class="lq-sous">Notes annexes <button type="button" class="lq-lien" data-tout="notes">tout</button> · <button type="button" class="lq-lien" data-rien="notes">aucune</button></div>
                @foreach($d['choixNotes'] as $c)
                    <label class="lq-coche"><input type="checkbox" name="champs[{{ $cleSel }}][notes][]" value="{{ $c }}" data-groupe="notes" @checked(in_array($c, $notesRetenues, true))>
                        <b>{{ $c }}</b> <span>{{ $titresNotes[$c] ?? '' }}</span>
                        @if(($d['notes'][$c]['donnees'] ?? false) && $regime === 'sn')<i class="lq-pastille" title="La note a des données">●</i>@endif</label>
                @endforeach
                <div class="lq-sous">États supplémentaires DGI &amp; INS <button type="button" class="lq-lien" data-tout="dgi">tout</button> · <button type="button" class="lq-lien" data-rien="dgi">aucun</button></div>
                @foreach($d['choixDgi'] as $c)
                    <label class="lq-coche"><input type="checkbox" name="champs[{{ $cleSel }}][dgi][]" value="{{ $c }}" data-groupe="dgi" @checked(in_array($c, $dgiRetenus, true))>
                        <b>{{ $c }}</b> <span>{{ \App\Services\Liasse\DossierLiasse::ETATS_DGI[$c][0] }}</span></label>
                @endforeach
                <input type="hidden" name="champs[{{ $cleSel }}][notes][]" value="">
                <input type="hidden" name="champs[{{ $cleSel }}][dgi][]" value="">
            </div>
        </div>

        <div class="tab-pane fade" id="lqO-fiches" role="tabpanel">
            <div class="lq-sous">Fiche R1 et page de garde</div>
            <div class="lq-grille">
                <div><label>États financiers approuvés par l'AG</label>
                    <select name="champs[approuve]" class="form-select form-select-sm">
                        <option value="">—</option>
                        <option value="oui" @selected(($s['approuve'] ?? '') === 'oui')>Oui</option>
                        <option value="non" @selected(($s['approuve'] ?? '') === 'non')>Non</option>
                    </select></div>
                <div><label>Date d'arrêté des comptes</label><input class="form-control form-control-sm" name="champs[date_arrete]" value="{{ $s['date_arrete'] ?? '' }}" placeholder="{{ $d['ident']['fin']->format('d/m/Y') }}"></div>
                <div><label>Date de signature</label><input class="form-control form-control-sm" name="champs[date_signature]" value="{{ $s['date_signature'] ?? '' }}" placeholder="jj/mm/aaaa"></div>
                <div><label>Nombre d'exemplaires déposés</label><input class="form-control form-control-sm" name="champs[nb_exemplaires]" value="{{ $s['nb_exemplaires'] ?? '' }}"></div>
            </div>
            <div class="lq-sous">Fiche R2 : activités de l'entreprise</div>
            <table class="lq-tab">
                <tr><th>Désignation de l'activité</th><th style="width:120px">Code CIAP</th><th style="width:150px">Chiffre d'affaires HT</th></tr>
                @for($i = 0; $i < 6; $i++)
                    <tr>
                        <td><input class="form-control form-control-sm" name="champs[activites][{{ $i }}][designation]" value="{{ $act[$i]['designation'] ?? '' }}"></td>
                        <td><input class="form-control form-control-sm" name="champs[activites][{{ $i }}][code]" value="{{ $act[$i]['code'] ?? '' }}"></td>
                        <td><input class="form-control form-control-sm text-end" name="champs[activites][{{ $i }}][montant]" value="{{ $act[$i]['montant'] ?? '' }}"></td>
                    </tr>
                @endfor
            </table>
        </div>

        <div class="tab-pane fade" id="lqO-n2" role="tabpanel">
            @foreach($n2Titres as $k => $t)
                <label>{{ $t }}</label>
                <textarea class="form-control form-control-sm mb-2" rows="{{ $k === 'b' ? 5 : 2 }}" name="champs[n2_{{ $k }}]" placeholder="{{ $n2[$k] ?? '' }}">{{ $s['n2_' . $k] ?? '' }}</textarea>
            @endforeach
            <small class="text-muted">Laissé vide, le texte proposé (en grisé) est imprimé.</small>
        </div>

        @if($regime === 'sn')
            <div class="tab-pane fade" id="lqO-n27b" role="tabpanel">
                <p class="lq-aide">Note 27B : effectifs, masse salariale et personnel extérieur.</p>
                @foreach(['eff' => 'Effectifs', 'mas' => 'Masse salariale', 'ext' => 'Personnel extérieur (facturation à l\'entité)'] as $b => $tb)
                    <div class="lq-sous">{{ $tb }}</div>
                    <table class="lq-tab">
                        <tr><th>Qualification</th>@foreach($colsEff as $c => $lc)<th>{{ $lc }}</th>@endforeach</tr>
                        @foreach($qual as $q => [$lq])
                            <tr><td style="font-size:12px">{{ $lq }}</td>
                                @foreach($colsEff as $c => $lc)<td><input class="form-control form-control-sm text-end" name="champs[effectifs][{{ $b }}][{{ $q }}][{{ $c }}]" value="{{ $eff[$b][$q][$c] ?? '' }}"></td>@endforeach
                            </tr>
                        @endforeach
                    </table>
                @endforeach
                <div class="lq-grille">
                    <div><label>Permanents (YF)</label><input class="form-control form-control-sm" name="champs[effectifs][permanents]" value="{{ $eff['permanents'] ?? '' }}"></div>
                    <div><label>Saisonniers (YG)</label><input class="form-control form-control-sm" name="champs[effectifs][saisonniers]" value="{{ $eff['saisonniers'] ?? '' }}"></div>
                    <div><label>Effectif N-1 (note 31)</label><input class="form-control form-control-sm" name="champs[effectif_n1]" value="{{ $s['effectif_n1'] ?? '' }}"></div>
                    <div><label>Dividende proposé (note 31)</label><input class="form-control form-control-sm" name="champs[dividende_propose]" value="{{ $s['dividende_propose'] ?? '' }}"></div>
                </div>
            </div>

            <div class="tab-pane fade" id="lqO-n37" role="tabpanel">
                <p class="lq-aide">Note 37 : détermination de l'impôt sur le résultat.</p>
                @foreach($n37 as $k => [$tb, $nl])
                    @php $l = $j('n37_' . $k); @endphp
                    <div class="lq-sous">{{ $tb }}</div>
                    <table class="lq-tab">
                        @for($i = 0; $i < $nl; $i++)
                            <tr>
                                <td><input class="form-control form-control-sm" name="champs[n37_{{ $k }}][{{ $i }}][lib]" value="{{ $l[$i]['lib'] ?? '' }}" placeholder="Libellé"></td>
                                <td style="width:170px"><input class="form-control form-control-sm text-end" name="champs[n37_{{ $k }}][{{ $i }}][montant]" value="{{ $l[$i]['montant'] ?? '' }}" placeholder="Montant"></td>
                            </tr>
                        @endfor
                    </table>
                @endforeach
                <div class="lq-grille">
                    <div><label>Taux de l'impôt (%)</label><input class="form-control form-control-sm" name="champs[n37_taux]" value="{{ $s['n37_taux'] ?? '' }}" placeholder="25"></div>
                    <div><label>Impôt minimum forfaitaire</label><input class="form-control form-control-sm" name="champs[n37_imf]" value="{{ $s['n37_imf'] ?? '' }}"></div>
                </div>
            </div>
        @endif

        <div class="tab-pane fade" id="lqO-com" role="tabpanel">
            <p class="lq-aide">« Proposer » rédige un commentaire à partir des chiffres de la note@if($ia), « IA » le fait rédiger par l'IA de l'entreprise@endif.
                Le texte proposé reste modifiable et n'est enregistré qu'avec « Enregistrer ».</p>
            @foreach($notesCom as $code)
                @php $cle = 'commentaire_' . \App\Services\Liasse\DossierLiasse::cle($code); @endphp
                <div class="lq-com">
                    <div class="lq-com-tete">
                        <label for="com_{{ $cle }}">Note {{ $code }} — {{ $d['notes'][$code]['titre'] }}</label>
                        <button type="button" class="lq-btn clair" data-proposer="{{ $code }}" data-source="regles" data-cible="com_{{ $cle }}"><i class="fas fa-magic"></i> Proposer</button>
                        @if($ia)
                            <button type="button" class="lq-btn clair" data-proposer="{{ $code }}" data-source="ia" data-cible="com_{{ $cle }}"><i class="fas fa-robot"></i> IA</button>
                        @endif
                    </div>
                    <textarea class="form-control form-control-sm" rows="3" id="com_{{ $cle }}" name="champs[{{ $cle }}]">{{ $s[$cle] ?? '' }}</textarea>
                    <div class="lq-com-msg" id="msg_com_{{ $cle }}"></div>
                </div>
            @endforeach
            @if(!$notesCom)<p class="lq-aide">Aucune note imprimée n'a de commentaire à saisir.</p>@endif
        </div>

        @foreach($fiches as $k => [$code, $t])
            <div class="tab-pane fade" id="lqO-{{ $k }}" role="tabpanel" data-fiche-volet>
                <p class="lq-aide">Cliquez sur la case <b>A</b> ou <b>N/A</b> d'une ligne : {{ $k === 'r4' ? 'la note est jointe ou retirée' : 'l\'état est joint ou retiré' }}, la liasse est renumérotée. C'est le même enregistrement que sur la page de la liasse.</p>
                <div class="lq-fiche-volet lf-zone">
                    @foreach($pagesFiche($code) as $q)
                        @include('reporting.liasse.feuille', ['p' => $q, 'idFeuille' => 'volet-' . $q['code']])
                    @endforeach
                </div>
            </div>
        @endforeach

        </div>
        <div class="lq-volet-pied">
            <button type="button" class="lq-btn clair" data-bs-dismiss="offcanvas">Fermer</button>
            <button class="lq-btn vert"><i class="fas fa-save"></i> Enregistrer</button>
        </div>
    </form>
</div>
