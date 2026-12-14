@extends('superadmin.gouvernance.layout')

@push('styles')
<style>
    .mc-choix { display:grid !important; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:12px; margin-bottom:18px; }
    .mc-choix button { display:flex; gap:12px; align-items:center; text-align:left; background:#fff; border:1.5px solid #e5eaf2; border-radius:14px; padding:14px 16px; cursor:pointer; transition:.15s; }
    .mc-choix button:hover { border-color:#bfdbfe; background:#f8fbff; }
    .mc-choix button.on { border-color:#2563eb; background:#eff6ff; box-shadow:0 8px 20px -16px rgba(30,64,175,.7); }
    .mc-choix .ic { width:40px; height:40px; border-radius:11px; display:grid; place-items:center; background:#eff6ff; color:#1e40af; font-size:16px; flex:none; }
    .mc-choix button.on .ic { background:#1e40af; color:#fff; }
    .content-wrapper .gv .mc-choix .ic { width:40px !important; }
    .mc-choix b { display:block; font-size:14px; color:#0f172a; }
    .mc-choix small { font-size:12px; color:#64748b; }
    .mc-mdp { max-width:560px; }
    .mc-json { background:#0f172a; color:#e2e8f0; padding:14px; border-radius:12px; font-size:12px; max-height:52vh; overflow:auto; margin:0; white-space:pre-wrap; word-break:break-word; }
    .mc-pagination { padding:12px 16px; border-top:1px solid #eef2f7; }
    .mc-pagination nav { width:auto !important; }
</style>
@endpush

@section('gv-contenu')
@php
    $boutons = [
        'archives' => ['fa-box-archive', 'Archives des suppressions', 'Tout ce qui a été supprimé, gardé ' . \App\Models\ArchivedRecord::RETENTION_JOURS . ' jours'],
        'corbeille' => ['fa-trash-can-arrow-up', 'Corbeille des entreprises', 'Entreprises supprimées, récupérables ' . \App\Models\Company::CORBEILLE_JOURS . ' jours'],
        'mot_de_passe' => ['fa-key', 'Mon mot de passe', 'Changer le mot de passe de ce compte'],
    ];
@endphp

<div class="mc-choix" role="tablist">
    @foreach($permises as $s)
        @php [$ic, $lib, $desc] = $boutons[$s]; @endphp
        <button type="button" role="tab" data-section="{{ $s }}" class="{{ $section === $s ? 'on' : '' }}" aria-selected="{{ $section === $s ? 'true' : 'false' }}">
            <span class="ic"><i class="fa-solid {{ $ic }}"></i></span>
            <span><b>{{ $lib }}</b><small>{{ $desc }}</small></span>
        </button>
    @endforeach
</div>

{{-- ═════════════ ARCHIVES ═════════════ --}}
@if(in_array('archives', $permises, true))
<section id="section-archives" @if($section !== 'archives') hidden @endif>
    <div class="gv-bar"><p>Tout ce qui a été supprimé dans l'application, tous dossiers confondus, gardé {{ $stats['retention'] }} jours. Les dossiers eux-mêmes supprimés y figurent : c'est le seul endroit où leurs archives restent joignables. Ce qui a été supprimé avant la mise en place de l'archive n'y figure pas.</p></div>

    <div class="gv-kpis">
        @foreach ([
            ['Lignes conservées', $stats['total'], 'fa-box-archive', 'bleu'],
            ['Opérations', $stats['lots'], 'fa-layer-group', 'violet'],
            ['Expirent sous 7 jours', $stats['expire_7j'], 'fa-hourglass-half', 'orange'],
            ['Dossiers supprimés', $stats['orphelines'], 'fa-building-circle-xmark', 'rouge'],
            ['Remises en place', $stats['remises'], 'fa-rotate-left', 'vert'],
        ] as [$lib, $val, $ic, $ton])
            <div class="gv-kpi {{ $ton }}"><i class="fa-solid {{ $ic }}"></i><div><b>{{ number_format($val, 0, ',', ' ') }}</b><small>{{ $lib }}</small></div></div>
        @endforeach
    </div>

    <div class="gv-card">
        <form method="GET" action="{{ route('superadmin.mon_compte') }}" class="gv-filtres" style="padding:14px 16px;border-bottom:1px solid #eef2f7">
            <input type="hidden" name="section" value="archives">
            <select name="company_id" class="gv-select">
                <option value="">Tous les dossiers</option>
                @foreach($parDossier as $d)
                    <option value="{{ $d['company_id'] }}" @selected(request('company_id') == $d['company_id'])>{{ $d['nom'] ?? 'Dossier supprimé (#' . $d['company_id'] . ')' }} — {{ $d['lignes'] }}</option>
                @endforeach
            </select>
            <select name="module" class="gv-select">
                <option value="">Tous les types</option>
                @foreach($modules as $m)<option value="{{ $m }}" @selected(request('module') === $m)>{{ $m }}</option>@endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" class="gv-input" placeholder="Chercher un libellé…" autocomplete="off" style="max-width:260px">
            <label class="d-flex gap-2 align-items-center m-0" style="font-size:12.5px;cursor:pointer"><input type="checkbox" name="orphelines" value="1" @checked(request()->boolean('orphelines'))> Dossiers supprimés seulement</label>
            <button class="gv-btn gv-btn-primaire gv-btn-sm"><i class="fa-solid fa-filter"></i> Filtrer</button>
            <a href="{{ route('superadmin.mon_compte', ['section' => 'archives']) }}" class="gv-btn gv-btn-clair gv-btn-sm">Effacer</a>
        </form>

        <div class="gv-table-zone">
            <table class="gv-table">
                <thead><tr><th>Supprimé le</th><th>Dossier</th><th>Type</th><th>Libellé</th><th>Par</th><th>Expire le</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                @forelse($archives as $a)
                    <tr>
                        <td style="white-space:nowrap">{{ optional($a->deleted_at)->format('d/m/Y H:i') }}</td>
                        <td>
                            @if(isset($vivantes[$a->company_id])){{ $vivantes[$a->company_id] }}
                            @elseif(isset($enCorbeille[$a->company_id])){{ $enCorbeille[$a->company_id] }} <span class="gv-badge gv-b-orange">en corbeille</span>
                            @else<span class="gv-badge gv-b-rouge">Dossier supprimé</span> <span class="gv-sous">#{{ $a->company_id }}</span>@endif
                        </td>
                        <td><span class="gv-badge gv-b-bleu">{{ class_basename($a->model_type) }}</span></td>
                        <td>{{ $a->label }}</td>
                        <td class="gv-sous">{{ trim(($a->user->name ?? '') . ' ' . ($a->user->last_name ?? '')) ?: 'Inconnu' }}</td>
                        <td class="gv-sous" style="white-space:nowrap">{{ optional($a->expires_at)->format('d/m/Y') }}</td>
                        <td>
                            <div class="gv-cellule-actions" style="justify-content:flex-end">
                                @if($a->restored_at)
                                    <span class="gv-badge gv-b-vert" title="Remise en place le {{ $a->restored_at->format('d/m/Y H:i') }}"><i class="fa-solid fa-rotate-left"></i> remise en place</span>
                                @else
                                    <button type="button" class="gv-ico vert" title="Remettre en place"
                                            onclick="mcRemettre(this)"
                                            data-apercu="{{ route('superadmin.archives.apercu_restauration', $a->id) }}"
                                            data-action="{{ route('superadmin.archives.restaurer', $a->id) }}"
                                            data-libelle="{{ $a->label }}"><i class="fa-solid fa-rotate-left"></i></button>
                                @endif
                                <button type="button" class="gv-ico" title="Voir le contenu" onclick="mcVoir('{{ route('superadmin.archives.show', $a->id) }}')"><i class="fa-solid fa-eye"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="gv-vide"><i class="fa-solid fa-box-open"></i>
                        Aucune suppression conservée pour ces critères.
                        @if($stats['total'] > 0)
                            <br>L'archive contient pourtant {{ number_format($stats['total'], 0, ',', ' ') }} ligne(s) : ce sont les filtres qui les écartent.
                            <a href="{{ route('superadmin.mon_compte', ['section' => 'archives']) }}">Les voir toutes</a>.
                        @endif
                    </div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($archives->hasPages())
            <div class="mc-pagination">{{ $archives->links() }}</div>
        @endif
    </div>
</section>
@endif

{{-- ═════════════ CORBEILLE ═════════════ --}}
@if(in_array('corbeille', $permises, true))
<section id="section-corbeille" @if($section !== 'corbeille') hidden @endif>
    <div class="gv-bar"><p>Une entreprise supprimée garde sa comptabilité intacte pendant <b>{{ \App\Models\Company::CORBEILLE_JOURS }} jours</b>. Elle n'apparaît plus nulle part, mais rien n'est perdu : la remettre en place la restitue avec ses écritures, ses exercices et son plan comptable.</p></div>

    <div class="gv-card">
        <div class="gv-table-zone">
            <table class="gv-table">
                <thead><tr><th>Entreprise</th><th>Supprimée le</th><th>Comptabilité</th><th>Effacement définitif</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                @forelse($entreprises as $e)
                    @php
                        $c = $e['modele'];
                        $urgent = $e['jours_restants'] <= 7;
                        $restaurer = [
                            'titre' => 'Remettre « ' . $c->company_name . ' » en place ?',
                            'texte' => "L'entreprise revient avec toute sa comptabilité.",
                            'etapes' => [
                                ['niveau' => '', 'texte' => "L'entreprise et ses filiales en corbeille sont remises en place."],
                                ['niveau' => '', 'texte' => number_format($e['ecritures'], 0, ',', ' ') . ' écriture(s) et ' . $e['exercices'] . ' exercice(s) redeviennent visibles.'],
                                ['niveau' => 'attention', 'texte' => "Les accès des collaborateurs ne reviennent pas d'eux-mêmes : ils sont à redonner depuis la page Affectations."],
                            ],
                            'action' => route('superadmin.corbeille.restaurer', $c->id),
                            'methode' => 'POST', 'bouton' => 'Remettre en place', 'couleur' => 'bleu', 'icone' => 'fa-rotate-left',
                        ];
                        $effacer = [
                            'titre' => 'Effacer définitivement « ' . $c->company_name . ' » ?',
                            'texte' => 'Cette action ne peut pas être annulée.',
                            'etapes' => [
                                ['niveau' => 'danger', 'texte' => number_format($e['ecritures'], 0, ',', ' ') . " écriture(s) partent dans l'archive des suppressions (récupérables " . \App\Models\ArchivedRecord::RETENTION_JOURS . ' jours, ligne par ligne).'],
                                ['niveau' => 'danger', 'texte' => $e['exercices'] . ' exercice(s), les codes journaux et le plan comptable sont effacés.'],
                                ['niveau' => 'danger', 'texte' => "L'entreprise et ses filiales en corbeille sont effacées de la base."],
                            ],
                            'saisie' => $c->company_name,
                            'action' => route('superadmin.corbeille.definitif', $c->id),
                            'methode' => 'DELETE', 'bouton' => 'Effacer définitivement',
                        ];
                    @endphp
                    <tr>
                        <td><div class="gv-nom">{{ $c->company_name }}</div><div class="gv-sous">{{ $c->juridique_form }} @if($c->company_code) · {{ $c->company_code }} @endif</div></td>
                        <td style="white-space:nowrap">{{ $c->deleted_at->format('d/m/Y H:i') }}</td>
                        <td><span class="gv-badge gv-b-bleu">{{ number_format($e['ecritures'], 0, ',', ' ') }} écriture(s)</span> <span class="gv-sous">{{ $e['exercices'] }} exercice(s)</span></td>
                        <td style="white-space:nowrap"><span class="gv-badge {{ $urgent ? 'gv-b-rouge' : 'gv-b-gris' }}">dans {{ $e['jours_restants'] }} jour(s)</span> <span class="gv-sous">le {{ $e['expire_le']->format('d/m/Y') }}</span></td>
                        <td>
                            <div class="gv-cellule-actions" style="justify-content:flex-end">
                                <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" onclick='GV.confirmer({{ json_encode($restaurer, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }})'><i class="fa-solid fa-rotate-left"></i> Remettre en place</button>
                                <button type="button" class="gv-ico rouge" title="Effacer définitivement" onclick='GV.confirmer({{ json_encode($effacer, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }})'><i class="fa-solid fa-trash-can"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="gv-vide"><i class="fa-solid fa-trash-can"></i>La corbeille est vide.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endif

{{-- ═════════════ MOT DE PASSE ═════════════ --}}
<section id="section-mot_de_passe" @if($section !== 'mot_de_passe') hidden @endif>
    <div class="gv-card mc-mdp">
        <div class="gv-card-tete"><h3>Changer mon mot de passe</h3></div>
        <form method="POST" action="{{ route('superadmin.mot_de_passe.enregistrer') }}" class="gv-card-corps" autocomplete="off">
            @csrf
            <p class="gv-sous mb-3">Connecté en tant que <b>{{ auth()->user()->email_adresse }}</b>. L'ancien mot de passe est demandé : sans lui, une session laissée ouverte suffirait à prendre le compte.</p>
            <div class="gv-champ mb-3">
                <label class="gv-label">Mot de passe actuel</label>
                <input type="password" name="mot_de_passe_actuel" required autocomplete="current-password" class="gv-input">
                @error('mot_de_passe_actuel')<div class="gv-erreur">{{ $message }}</div>@enderror
            </div>
            <div class="gv-grille mb-3">
                <div class="gv-champ">
                    <label class="gv-label">Nouveau mot de passe</label>
                    <input type="password" name="nouveau" required autocomplete="new-password" class="gv-input">
                    <span class="gv-aide">Dix caractères au moins, avec des lettres et des chiffres.</span>
                    @error('nouveau')<div class="gv-erreur">{{ $message }}</div>@enderror
                </div>
                <div class="gv-champ">
                    <label class="gv-label">Répéter le nouveau mot de passe</label>
                    <input type="password" name="nouveau_confirmation" required autocomplete="new-password" class="gv-input">
                </div>
            </div>
            <div class="gv-alerte info"><i class="fa-solid fa-circle-info mt-1"></i><div>Après le changement, les autres sessions ouvertes sur ce compte sont fermées. Vous restez connecté ici.</div></div>
            <button class="gv-btn gv-btn-primaire"><i class="fa-solid fa-key"></i> Changer le mot de passe</button>
        </form>
    </div>
</section>

{{-- Contenu complet d'une ligne supprimée --}}
<div class="gv-modal" id="modalArchive" role="dialog" aria-modal="true">
    <div class="gv-modal-boite moyen">
        <div class="gv-modal-tete"><div><h4 id="mcTitre">Donnée supprimée</h4><small id="mcEntete"></small></div><button type="button" class="gv-fermer" data-gv-fermer>&times;</button></div>
        <div class="gv-modal-corps"><pre class="mc-json" id="mcContenu"></pre></div>
        <div class="gv-modal-pied"><button type="button" class="gv-btn gv-btn-clair" data-gv-fermer>Fermer</button></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Les trois boutons : la section choisie reste dans l'adresse.
    document.querySelectorAll('.mc-choix [data-section]').forEach(b => b.addEventListener('click', () => {
        const s = b.dataset.section;
        document.querySelectorAll('.mc-choix [data-section]').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
        document.querySelectorAll('section[id^="section-"]').forEach(p => p.hidden = p.id !== 'section-' + s);
        const u = new URL(location.href);
        if (s !== 'archives') { ['company_id', 'module', 'search', 'orphelines', 'page', 'per_page'].forEach(k => u.searchParams.delete(k)); }
        u.searchParams.set('section', s);
        history.replaceState(null, '', u);
    }));

    window.mcVoir = async function (url) {
        document.getElementById('mcTitre').textContent = 'Chargement…';
        document.getElementById('mcEntete').textContent = '';
        document.getElementById('mcContenu').textContent = '';
        GV.ouvrir('modalArchive');
        try {
            const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) throw new Error();
            const d = await r.json();
            document.getElementById('mcTitre').textContent = d.libelle || d.modele;
            document.getElementById('mcEntete').textContent = `${d.modele} · ${d.entreprise} · supprimé le ${d.supprime_le} par ${d.par} · expire le ${d.expire_le}`;
            document.getElementById('mcContenu').textContent = JSON.stringify(d.contenu, null, 2);
        } catch (e) { document.getElementById('mcTitre').textContent = 'Contenu indisponible'; }
    };

    // Remettre en place : on annonce ce qui revient avant de l'écrire.
    window.mcRemettre = async function (b) {
        let d = null;
        try { const r = await fetch(b.dataset.apercu, { headers: { 'Accept': 'application/json' } }); d = r.ok ? await r.json() : null; } catch (e) {}
        if (!d) { GV.confirmer({ titre: 'Vérification impossible', texte: 'Réessayez dans un instant.', couleur: 'orange', icone: 'fa-triangle-exclamation', action: '#', bouton: 'Fermer' }); document.getElementById('gvConfirmBouton').disabled = true; return; }
        const lot = d.lot && d.lignes_du_lot > 1;
        GV.confirmer({
            titre: 'Remettre en place « ' + (b.dataset.libelle || '') + ' » ?',
            texte: 'La ligne revient sous son identifiant d\'origine.',
            etapes: [{ niveau: d.possible ? '' : 'danger', texte: d.raison || '' }],
            note: lot ? `Cette ligne fait partie d'une suppression groupée de ${d.lignes_du_lot} ligne(s) encore absente(s). Vous pouvez remettre tout le lot pour rendre la suppression telle qu'elle était.` : null,
            champs: lot ? `<label class="d-flex gap-2 align-items-center mt-1" style="font-size:13px;cursor:pointer"><input type="checkbox" id="mcToutLeLot"> Remettre tout le lot (${d.lignes_du_lot} lignes)</label><input type="hidden" name="batch_id" value="${GV.echapper(d.lot)}" disabled id="mcLotId">` : '',
            action: b.dataset.action, methode: 'POST', bouton: 'Remettre en place', couleur: 'bleu', icone: 'fa-rotate-left',
        });
        const bouton = document.getElementById('gvConfirmBouton');
        bouton.disabled = !d.possible;
        const coche = document.getElementById('mcToutLeLot');
        if (coche) coche.addEventListener('change', () => {
            const form = document.getElementById('gvConfirmForm');
            form.action = coche.checked ? @json(route('superadmin.archives.restaurer_lot')) : b.dataset.action;
            document.getElementById('mcLotId').disabled = !coche.checked;
            bouton.textContent = coche.checked ? 'Remettre tout le lot' : 'Remettre en place';
            bouton.disabled = !coche.checked && !d.possible;
        });
    };
})();
</script>
@endpush
