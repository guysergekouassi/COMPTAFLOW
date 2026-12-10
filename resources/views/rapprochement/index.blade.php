<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@include('rapprochement.partials.style')
<style>
    .rb .rb-grille { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:16px; align-items:start; }
    @media (max-width: 1200px) { .rb .rb-grille { grid-template-columns:minmax(0,1fr); } }
    .rb .rb-etape { display:grid; grid-template-columns:34px minmax(0,1fr); gap:14px; padding:16px 0; border-bottom:1px dashed var(--bord); }
    .rb .rb-etape:last-child { border-bottom:0; }
    .content-wrapper .rb .rb-etape > * { width:auto !important; }
    .rb .rb-num { width:30px; height:30px; border-radius:50%; background:#e8effc; color:var(--bleu); font-weight:800; display:grid; place-items:center; font-size:13px; }
    .rb .rb-etape.fait .rb-num { background:var(--bleu2); color:#fff; }
    .rb .rb-etape.inactive { opacity:.45; pointer-events:none; }
    .rb .rb-etape h3 { font-size:14px !important; font-weight:800 !important; margin:4px 0 10px !important; color:var(--texte); }
    .rb .rb-ligne { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; }
    .content-wrapper .rb .rb-ligne > * { width:auto !important; }
    .rb .rb-ligne .rb-champ { min-width:170px; flex:1 1 170px; }
    .rb .rb-depot { border:2px dashed #c7d3e6; border-radius:14px; padding:18px; display:flex; align-items:center; gap:14px; background:#fbfcfe; cursor:pointer; transition:.15s; }
    .content-wrapper .rb .rb-depot > * { width:auto !important; }
    .rb .rb-depot:hover, .rb .rb-depot.survol { border-color:var(--bleu2); background:#f3f7ff; }
    .rb .rb-depot i { font-size:24px; color:var(--bleu2); }
    .rb .rb-mapping { display:grid; grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); gap:12px; }
    .rb .rb-modes { display:inline-flex; background:#eef2f7; border-radius:10px; padding:3px; gap:3px; margin-bottom:12px; }
    .content-wrapper .rb .rb-modes > * { width:auto !important; }
    .rb .rb-modes button { border:0; background:transparent; padding:6px 12px; border-radius:8px; font-size:12.5px; font-weight:700; color:#475569; }
    .rb .rb-modes button.on { background:#fff; color:var(--bleu); box-shadow:0 1px 3px rgba(15,23,42,.12); }
    .rb .rb-brut { max-height:230px; overflow:auto; border:1px solid var(--bord); border-radius:12px; margin-top:14px; }
    .rb .rb-brut table { font-size:12px; border-collapse:collapse; width:max-content; min-width:100%; }
    .rb .rb-brut td, .rb .rb-brut th { padding:5px 9px; border-bottom:1px solid #f1f5f9; white-space:nowrap; max-width:260px; overflow:hidden; text-overflow:ellipsis; }
    .rb .rb-brut th { position:sticky; top:0; background:#f8fafc; font-size:11px; color:#475569; }
    .rb .rb-brut tr.entete td { background:#fff7ed; font-weight:700; }
    .rb .rb-brut tr.avant td { color:#cbd5e1; }
    .rb .rb-tag { display:inline-block; margin-left:4px; padding:1px 6px; border-radius:6px; font-size:10px; font-weight:800; color:#fff; background:var(--bleu2); }
    .rb .rb-resume { display:flex; flex-wrap:wrap; gap:8px; margin:12px 0 0; }
    .rb .rb-aside h4 { font-size:13px !important; font-weight:800 !important; margin:0 0 8px !important; }
    .rb .rb-aside ul { padding-left:18px; margin:0 0 12px; color:#334155; font-size:12.5px; line-height:1.6; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Rapprochement <span class="text-gradient">bancaire</span>'])
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y rb">

                    @if(session('success'))<div class="rb-alerte ok"><i class="fa-solid fa-circle-check"></i><div>{{ session('success') }}</div></div>@endif
                    @if(session('error'))<div class="rb-alerte err"><i class="fa-solid fa-triangle-exclamation"></i><div>{{ session('error') }}</div></div>@endif
                    @if($errors->any())<div class="rb-alerte err"><i class="fa-solid fa-triangle-exclamation"></i><div>{{ $errors->first() }}</div></div>@endif

                    <div class="rb-grille">
                        <div>
                            <div class="rb-carte">
                                <div class="rb-carte-tete">
                                    <div class="rb-ico"><i class="fa-solid fa-scale-balanced"></i></div>
                                    <div style="flex:1">
                                        <h2>Nouveau rapprochement</h2>
                                        <small>Relevé de la banque ↔ écritures du compte banque, sur l'exercice en cours.</small>
                                    </div>
                                    @if($exercice)
                                        <span class="rb-pastille bleu"><i class="fa-regular fa-calendar"></i> Exercice {{ \Carbon\Carbon::parse($exercice->date_debut)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y') }}</span>
                                    @endif
                                </div>

                                @if($journaux->isEmpty())
                                    <div class="rb-vide">
                                        <i class="fa-solid fa-building-columns" style="font-size:28px;color:#94a3b8"></i>
                                        <p class="mt-3 mb-1 fw-bold" style="color:#334155">Aucun journal de banque</p>
                                        <p class="mb-3">Créez un journal de type « Trésorerie » rattaché à un compte 52 (banque) pour pouvoir le rapprocher.</p>
                                        @if(Route::has('admin.config.journals'))
                                            <a class="rb-btn primaire" href="{{ route('admin.config.journals') }}"><i class="fa-solid fa-gear"></i> Paramétrer les journaux</a>
                                        @endif
                                    </div>
                                @elseif(!$exercice)
                                    <div class="rb-vide">Aucun exercice comptable : créez ou sélectionnez un exercice pour rapprocher.</div>
                                @else
                                <form id="rbForm" method="POST" action="{{ route('rapprochement.lancer') }}" class="rb-corps" style="padding-top:4px">
                                    @csrf
                                    <input type="hidden" name="jeton" id="rbJeton">
                                    <div id="rbMappingInputs"></div>

                                    {{-- Étape 1 : banque --}}
                                    <div class="rb-etape fait" id="rbE1">
                                        <div class="rb-num">1</div>
                                        <div>
                                            <h3>Banque</h3>
                                            <div class="rb-ligne">
                                                <div class="rb-champ" style="max-width:520px">
                                                    <label for="rbJournal">Journal de banque</label>
                                                    <select id="rbJournal">
                                                        @foreach($journaux as $x)
                                                            <option value="{{ $x['journal']->id }}" data-memorise="{{ in_array($x['journal']->id, $memorises) ? 1 : 0 }}" @selected($x['journal']->id === $journalChoisi)>
                                                                {{ $x['journal']->code_journal }} — {{ $x['journal']->intitule }} (compte {{ $x['compte']->numero_de_compte }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <span id="rbMemoBadge" class="rb-pastille vert" style="margin-bottom:8px;display:none"><i class="fa-solid fa-wand-magic-sparkles"></i> Colonnes déjà mémorisées pour cette banque</span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Étape 2 : relevé --}}
                                    <div class="rb-etape" id="rbE2">
                                        <div class="rb-num">2</div>
                                        <div>
                                            <h3>Relevé bancaire</h3>
                                            <label class="rb-depot" id="rbDepot">
                                                <i class="fa-solid fa-file-arrow-up"></i>
                                                <div>
                                                    <div class="fw-bold" id="rbNomFichier">Déposez le relevé ici ou cliquez pour le choisir</div>
                                                    <div class="rb-aide">Excel (.xlsx, .xls) ou CSV, tel que fourni par la banque.</div>
                                                </div>
                                                <input type="file" id="rbFichier" accept=".xlsx,.xls,.ods,.csv,.txt" hidden>
                                            </label>
                                            <div id="rbErreurFichier" class="rb-alerte err mt-2" style="display:none"></div>
                                        </div>
                                    </div>

                                    {{-- Étape 3 : colonnes --}}
                                    <div class="rb-etape inactive" id="rbE3">
                                        <div class="rb-num">3</div>
                                        <div>
                                            <h3>Colonnes du relevé</h3>
                                            <div id="rbMemoOk" class="rb-alerte ok" style="display:none">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <div>Colonnes reconnues automatiquement (mémorisées pour cette banque). <a href="#" id="rbVoirMapping">Vérifier ou modifier</a></div>
                                            </div>
                                            <div id="rbMappingZone">
                                                <div class="rb-modes" id="rbModes">
                                                    <button type="button" data-mode="debit_credit" class="on">Colonnes Débit et Crédit</button>
                                                    <button type="button" data-mode="montant">Une colonne Montant (signé)</button>
                                                </div>
                                                <div class="rb-mapping">
                                                    <div class="rb-champ"><label>Ligne d'en-tête</label><input type="number" min="1" id="m_entete" value="1"></div>
                                                    <div class="rb-champ"><label>Date *</label><select id="m_date"></select></div>
                                                    <div class="rb-champ"><label>Libellé *</label><select id="m_libelle"></select></div>
                                                    <div class="rb-champ mode-dc"><label>Débit (sorties)</label><select id="m_debit"></select></div>
                                                    <div class="rb-champ mode-dc"><label>Crédit (entrées)</label><select id="m_credit"></select></div>
                                                    <div class="rb-champ mode-m" style="display:none"><label>Montant *</label><select id="m_montant"></select></div>
                                                    <div class="rb-champ mode-m" style="display:none"><label>Un montant positif est</label>
                                                        <select id="m_signe"><option value="positif_entree">une entrée (crédit)</option><option value="positif_sortie">une sortie (débit)</option></select></div>
                                                    <div class="rb-champ"><label>Référence</label><select id="m_reference"></select></div>
                                                    <div class="rb-champ"><label>Solde</label><select id="m_solde"></select></div>
                                                </div>
                                                <div class="rb-aide mt-2">Référence et solde sont facultatifs : la référence améliore le rapprochement automatique, le solde donne le solde bancaire de fin de période.</div>
                                                <div class="rb-brut" id="rbBrut"></div>
                                            </div>
                                            <div class="rb-resume" id="rbResume"></div>
                                            <div id="rbErreursLignes" class="rb-aide"></div>
                                        </div>
                                    </div>

                                    {{-- Étape 4 : période --}}
                                    <div class="rb-etape inactive" id="rbE4">
                                        <div class="rb-num">4</div>
                                        <div>
                                            <h3>Période et solde</h3>
                                            <div class="rb-ligne">
                                                <div class="rb-champ"><label for="rbDu">Du</label><input type="date" name="date_debut" id="rbDu" min="{{ \Carbon\Carbon::parse($exercice->date_debut)->format('Y-m-d') }}" max="{{ \Carbon\Carbon::parse($exercice->date_fin)->format('Y-m-d') }}" required></div>
                                                <div class="rb-champ"><label for="rbAu">Au</label><input type="date" name="date_fin" id="rbAu" min="{{ \Carbon\Carbon::parse($exercice->date_debut)->format('Y-m-d') }}" max="{{ \Carbon\Carbon::parse($exercice->date_fin)->format('Y-m-d') }}" required></div>
                                                <div class="rb-champ"><label for="rbSolde">Solde du relevé en fin de période</label><input type="text" name="solde_banque" id="rbSolde" inputmode="decimal" placeholder="ex. 12 500 000"></div>
                                                <div class="rb-champ" style="max-width:170px"><label for="rbTol">Écart de dates toléré</label><select name="tolerance" id="rbTol">
                                                    @foreach([0,2,3,5,7,10,15] as $t)<option value="{{ $t }}" @selected($t === 5)>{{ $t }} jour{{ $t > 1 ? 's' : '' }}</option>@endforeach
                                                </select></div>
                                            </div>
                                            <div class="rb-aide">Période devinée d'après les dates du relevé (modifiable). Le solde est repris du relevé s'il contient une colonne « Solde ».</div>
                                            <div class="mt-3">
                                                <button type="submit" class="rb-btn primaire" id="rbLancer" disabled><i class="fa-solid fa-bolt"></i> Rapprocher</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                @endif
                            </div>

                            <div class="rb-carte">
                                <div class="rb-carte-tete">
                                    <div class="rb-ico"><i class="fa-solid fa-clock-rotate-left"></i></div>
                                    <div><h2>Derniers rapprochements</h2><small>Les 10 plus récents de l'entreprise</small></div>
                                </div>
                                @if($historique->isEmpty())
                                    <div class="rb-vide">Aucun rapprochement pour le moment.</div>
                                @else
                                <div style="overflow-x:auto">
                                <table class="rb-table">
                                    <thead><tr><th>Banque</th><th>Période</th><th>Relevé</th><th class="num">Rapprochées</th><th>Statut</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach($historique as $h)
                                        <tr>
                                            <td class="fw-bold">{{ $h->codeJournal->code_journal ?? '—' }} <span class="rb-muted fw-normal">{{ $h->codeJournal->intitule ?? '' }}</span></td>
                                            <td>{{ $h->date_debut->format('d/m/Y') }} → {{ $h->date_fin->format('d/m/Y') }}</td>
                                            <td class="rb-muted" style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $h->nom_fichier_releve }}</td>
                                            <td class="num">{{ $h->pointages_count }} / {{ $h->lignes_releve_count }}</td>
                                            <td>@if($h->statut === 'valide')<span class="rb-pastille vert">Équilibré</span>@else<span class="rb-pastille ambre">Écart à expliquer</span>@endif</td>
                                            <td class="num">
                                                <a class="rb-btn petit" href="{{ route('rapprochement.show', $h->id) }}"><i class="fa-solid fa-eye"></i> Ouvrir</a>
                                                <form method="POST" action="{{ route('rapprochement.destroy', $h->id) }}" style="display:inline" onsubmit="return confirm('Supprimer ce rapprochement ?')">
                                                    @csrf @method('DELETE')
                                                    <button class="rb-btn petit danger" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                </div>
                                @endif
                            </div>
                        </div>

                        <aside class="rb-carte rb-aside">
                            <div class="rb-corps">
                                <h4><i class="fa-solid fa-circle-info text-primary"></i> Comment ça marche</h4>
                                <ul>
                                    <li>La comptabilité = les écritures du compte banque du journal choisi.</li>
                                    <li>Rapprochement automatique : même montant en sens opposé, dates proches (tolérance), puis libellé / référence les plus proches ; une ligne ne sert qu'une fois.</li>
                                    <li>Vous pouvez ensuite rapprocher ou défaire à la main, puis exporter en PDF ou Excel.</li>
                                </ul>
                                <h4><i class="fa-solid fa-table-columns text-primary"></i> Colonnes utiles du relevé</h4>
                                <ul>
                                    <li><b>Obligatoires</b> : date d'opération, libellé, montants (débit / crédit ou montant signé).</li>
                                    <li><b>Recommandées</b> : référence (n° de chèque, de virement) et solde.</li>
                                    <li>Les colonnes choisies sont mémorisées pour chaque banque.</li>
                                </ul>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

@if(!$journaux->isEmpty() && $exercice)
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const champs = ['date', 'libelle', 'debit', 'credit', 'montant', 'reference', 'solde'];
    const noms = { date: 'Date', libelle: 'Libellé', debit: 'Débit', credit: 'Crédit', montant: 'Montant', reference: 'Réf.', solde: 'Solde' };
    const $ = id => document.getElementById(id);
    let etat = { jeton: null, brut: [], mapping: null, colonnes: [] };
    const fmt = n => (n === null || n === undefined) ? '—' : Number(n).toLocaleString('fr-FR', { maximumFractionDigits: 2 });
    const dateFr = d => d ? d.split('-').reverse().join('/') : '—';
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    function majBadge() {
        const opt = $('rbJournal').selectedOptions[0];
        $('rbMemoBadge').style.display = opt && opt.dataset.memorise === '1' ? 'inline-flex' : 'none';
    }
    $('rbJournal').addEventListener('change', () => { majBadge(); if (etat.jeton) { $('rbFichier').value = ''; reinit(); } });
    majBadge();

    function reinit() {
        etat = { jeton: null, brut: [], mapping: null, colonnes: [] };
        $('rbNomFichier').textContent = 'Déposez le relevé ici ou cliquez pour le choisir';
        ['rbE3', 'rbE4'].forEach(id => $(id).classList.add('inactive'));
        $('rbE2').classList.remove('fait');
        $('rbLancer').disabled = true;
    }

    const depot = $('rbDepot');
    ['dragover', 'dragenter'].forEach(ev => depot.addEventListener(ev, e => { e.preventDefault(); depot.classList.add('survol'); }));
    ['dragleave', 'drop'].forEach(ev => depot.addEventListener(ev, () => depot.classList.remove('survol')));
    depot.addEventListener('drop', e => { e.preventDefault(); if (e.dataTransfer.files[0]) envoyer(e.dataTransfer.files[0]); });
    $('rbFichier').addEventListener('change', e => { if (e.target.files[0]) envoyer(e.target.files[0]); });

    async function envoyer(fichier) {
        $('rbErreurFichier').style.display = 'none';
        $('rbNomFichier').textContent = 'Lecture de « ' + fichier.name + ' »…';
        const fd = new FormData();
        fd.append('fichier', fichier);
        fd.append('journal_id', $('rbJournal').value);
        try {
            const r = await fetch(@json(route('rapprochement.fichier')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd });
            const d = await r.json();
            if (!r.ok) throw new Error(d.message || (d.errors ? Object.values(d.errors)[0][0] : 'Fichier refusé.'));
            etat.jeton = d.jeton; etat.brut = d.brut; etat.mapping = d.mapping;
            $('rbJeton').value = d.jeton;
            $('rbNomFichier').textContent = d.nom;
            $('rbE2').classList.add('fait');
            $('rbE3').classList.remove('inactive');
            $('rbMemoOk').style.display = d.memorise ? 'flex' : 'none';
            $('rbMappingZone').style.display = d.memorise ? 'none' : 'block';
            afficherMapping(d.apercu.colonnes);
            appliquerApercu(d.apercu, true);
        } catch (err) {
            $('rbNomFichier').textContent = 'Déposez le relevé ici ou cliquez pour le choisir';
            $('rbErreurFichier').textContent = err.message;
            $('rbErreurFichier').style.display = 'flex';
        }
    }

    $('rbVoirMapping').addEventListener('click', e => { e.preventDefault(); $('rbMappingZone').style.display = 'block'; $('rbMemoOk').style.display = 'none'; });

    function afficherMapping(colonnes) {
        etat.colonnes = colonnes;
        const m = etat.mapping;
        $('m_entete').value = m.entete;
        champs.forEach(c => {
            const sel = $('m_' + c);
            const facultatif = !['date', 'libelle'].includes(c);
            sel.innerHTML = (facultatif ? '<option value="">— aucune —</option>' : '<option value="">— choisir —</option>')
                + colonnes.map((t, i) => `<option value="${i}">${esc(t)}</option>`).join('');
            sel.value = m[c] === null || m[c] === undefined ? '' : String(m[c]);
        });
        $('m_signe').value = m.signe || 'positif_entree';
        modeAffiche(m.mode);
        dessinerBrut();
    }

    function modeAffiche(mode) {
        etat.mapping.mode = mode;
        document.querySelectorAll('#rbModes button').forEach(b => b.classList.toggle('on', b.dataset.mode === mode));
        document.querySelectorAll('.mode-dc').forEach(x => x.style.display = mode === 'montant' ? 'none' : '');
        document.querySelectorAll('.mode-m').forEach(x => x.style.display = mode === 'montant' ? '' : 'none');
    }
    document.querySelectorAll('#rbModes button').forEach(b => b.addEventListener('click', () => { modeAffiche(b.dataset.mode); recalculer(); }));

    function lireMapping() {
        const m = { entete: parseInt($('m_entete').value || '1', 10), mode: etat.mapping.mode, signe: $('m_signe').value };
        champs.forEach(c => { const v = $('m_' + c).value; m[c] = v === '' ? null : parseInt(v, 10); });
        return m;
    }

    function dessinerBrut() {
        const m = etat.mapping;
        const tags = {};
        champs.forEach(c => { if (m[c] !== null && m[c] !== undefined && (c !== 'debit' && c !== 'credit' || m.mode !== 'montant') && (c !== 'montant' || m.mode === 'montant')) tags[m[c]] = (tags[m[c]] || []).concat(noms[c]); });
        const largeur = Math.max(etat.colonnes.length, ...etat.brut.map(l => l.length));
        let h = '<table><thead><tr><th>#</th>';
        for (let i = 0; i < largeur; i++) h += `<th>${esc(etat.colonnes[i] || '')}${(tags[i] || []).map(t => `<span class="rb-tag">${t}</span>`).join('')}</th>`;
        h += '</tr></thead><tbody>';
        etat.brut.slice(0, Math.max(m.entete + 8, 10)).forEach((l, i) => {
            const cls = i + 1 === m.entete ? 'entete' : (i + 1 < m.entete ? 'avant' : '');
            h += `<tr class="${cls}"><td class="rb-muted">${i + 1}</td>` + Array.from({ length: largeur }, (_, k) => `<td title="${esc(l[k])}">${esc(l[k])}</td>`).join('') + '</tr>';
        });
        $('rbBrut').innerHTML = h + '</tbody></table>';
    }

    let minuteur;
    ['m_entete', ...champs.map(c => 'm_' + c), 'm_signe'].forEach(id => $(id).addEventListener('change', () => {
        if (id === 'm_entete') { etat.mapping.entete = parseInt($('m_entete').value || '1', 10); }
        recalculer(id === 'm_entete');
    }));

    function recalculer(nouvelEntete) {
        clearTimeout(minuteur);
        minuteur = setTimeout(async () => {
            const mapping = lireMapping();
            const r = await fetch(@json(route('rapprochement.apercu')), {
                method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ jeton: etat.jeton, mapping })
            });
            const d = await r.json();
            if (!r.ok) { $('rbResume').innerHTML = `<span class="rb-pastille rouge">${esc(d.message || 'Erreur')}</span>`; return; }
            etat.mapping = d.mapping;
            if (nouvelEntete) afficherMapping(d.apercu.colonnes); else dessinerBrut();
            appliquerApercu(d.apercu, false);
        }, 150);
    }

    function appliquerApercu(a, premiereFois) {
        const res = $('rbResume');
        if (!a.valide) {
            res.innerHTML = `<span class="rb-pastille ambre"><i class="fa-solid fa-triangle-exclamation"></i> ${esc(a.message || 'Colonnes incomplètes')}</span>`;
            $('rbE4').classList.add('inactive'); $('rbLancer').disabled = true;
            if (premiereFois) $('rbMappingZone').style.display = 'block';
            return;
        }
        res.innerHTML = `<span class="rb-pastille bleu"><i class="fa-solid fa-list"></i> ${a.nb} opération${a.nb > 1 ? 's' : ''}</span>`
            + `<span class="rb-pastille">du ${dateFr(a.date_min)} au ${dateFr(a.date_max)}</span>`
            + `<span class="rb-pastille vert">Entrées ${fmt(a.entrees)}</span>`
            + `<span class="rb-pastille rouge">Sorties ${fmt(a.sorties)}</span>`
            + (a.solde_final !== null ? `<span class="rb-pastille">Solde final ${fmt(a.solde_final)}</span>` : '');
        $('rbErreursLignes').innerHTML = a.nb_erreurs ? `${a.nb_erreurs} ligne(s) ignorée(s) : ` + a.erreurs.map(esc).join(' ') : '';
        $('rbE3').classList.add('fait');
        $('rbE4').classList.remove('inactive');
        $('rbDu').value = a.du || '';
        $('rbAu').value = a.au || '';
        $('rbSolde').value = a.solde_final !== null ? String(a.solde_final).replace('.', ',') : '';
        $('rbLancer').disabled = false;
    }

    $('rbForm').addEventListener('submit', () => {
        const m = lireMapping();
        $('rbMappingInputs').innerHTML = Object.entries(m).map(([k, v]) => `<input type="hidden" name="mapping[${k}]" value="${v === null ? '' : esc(v)}">`).join('');
        $('rbLancer').disabled = true;
        $('rbLancer').innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Rapprochement en cours…';
    });
})();
</script>
@endif
</body>
</html>
