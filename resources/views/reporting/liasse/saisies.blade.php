{{-- Saisies de l'exercice imprimées dans la liasse (fiche R1/R2, notes 2, 27B, 31, 37, commentaires des notes).
     Tout est enregistré par exercice et par entreprise (liasse_data, page SAISIES). --}}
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
    $notesCom = array_values(array_filter($d['notesImprimees'], fn ($c) => isset($d['notes'][$c])));
@endphp
<section class="lq-saisies" id="lqSaisies">
    <div class="lq-saisies-tete">
        <div>
            <h2>Saisies de l'exercice</h2>
            <p>Ces informations ne viennent pas de la comptabilité : elles sont imprimées telles quelles dans la liasse. L'identification de l'entité se modifie avec le bouton « Identification ».</p>
        </div>
    </div>
    <form method="POST" action="{{ route('reporting.liasse.donnees', $regime) }}">
        @csrf
        <input type="hidden" name="ancre" value="lqSaisies">

        <details open>
            <summary>Fiche R1 et page de garde</summary>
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
        </details>

        <details>
            <summary>Fiche R2 : activités de l'entreprise</summary>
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
        </details>

        <details>
            <summary>Note 2 : informations obligatoires</summary>
            @foreach($n2Titres as $k => $t)
                <label>{{ $t }}</label>
                <textarea class="form-control form-control-sm mb-2" rows="{{ $k === 'b' ? 5 : 2 }}" name="champs[n2_{{ $k }}]" placeholder="{{ $n2[$k] ?? '' }}">{{ $s['n2_' . $k] ?? '' }}</textarea>
            @endforeach
            <small class="text-muted">Laissé vide, le texte proposé (en grisé) est imprimé.</small>
        </details>

        @if($regime === 'sn')
            <details>
                <summary>Note 27B : effectifs, masse salariale et personnel extérieur</summary>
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
            </details>

            <details>
                <summary>Note 37 : détermination de l'impôt sur le résultat</summary>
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
            </details>
        @endif

        <details>
            <summary>Commentaires des notes annexes ({{ count($notesCom) }} notes imprimées)</summary>
            <p class="text-muted" style="font-size:12px">« Proposer » rédige un commentaire à partir des chiffres de la note ; relisez-le avant d'enregistrer.
                @unless($ia) La proposition par l'IA n'est pas disponible pour cette entreprise. @endunless</p>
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
                    <textarea class="form-control form-control-sm" rows="2" id="com_{{ $cle }}" name="champs[{{ $cle }}]">{{ $s[$cle] ?? '' }}</textarea>
                </div>
            @endforeach
        </details>

        <div class="lq-saisies-pied"><button class="lq-btn vert"><i class="fas fa-save"></i> Enregistrer les saisies</button></div>
    </form>
</section>
