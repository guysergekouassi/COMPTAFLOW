<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-bs-theme="light">
@include('components.head')
@include('gouvernance._style')
<style>
    .tch-prio { width: 9px; height: 9px; border-radius: 50%; display: inline-block; flex: 0 0 9px; }
    .tch-prio.urgent { background: #ef4444; } .tch-prio.high { background: #f59e0b; } .tch-prio.medium { background: #3b82f6; } .tch-prio.low { background: #94a3b8; }
    .tch-titre { font-weight: 700; color: var(--encre); display: flex; align-items: center; gap: 8px; }
    .tch-desc { color: var(--gris); font-size: 12.5px; margin-top: 2px; max-width: 620px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .tch-retard { color: #b91c1c; font-weight: 700; }
    .tch-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
    .tch-seg button { border: 0; background: transparent; padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; cursor: pointer; white-space: nowrap; }
    .tch-seg button:hover { color: var(--encre); }
    .tch-seg button.on { background: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.14); }
    .tch-seg button.on.pending { color: #b45309; } .tch-seg button.on.in_progress { color: #1d4ed8; } .tch-seg button.on.completed { color: #15803d; }
    .tch-grille { display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 14px; align-items: start; }
    @media (max-width: 1100px) { .tch-grille { grid-template-columns: minmax(0, 1fr); } }
    .tch-form .gv-champ { margin-bottom: 12px; }
    .tch-form .gv-champ input, .tch-form .gv-champ select, .tch-form .gv-champ textarea { width: 100%; }
    .tch-deux { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .tch-personnes { display: flex; flex-wrap: wrap; gap: 6px; }
    .tch-personnes label { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #dbe3ee; border-radius: 999px; padding: 4px 10px 4px 4px; font-size: 12.5px; cursor: pointer; margin: 0; background: #fff; text-transform: none; letter-spacing: 0; font-weight: 600; color: #334155; }
    .tch-personnes input { display: none; }
    .tch-personnes input:checked + label { border-color: var(--bleu2); background: #eff6ff; color: var(--bleu); font-weight: 700; }
    .tch-qui { display: flex; flex-wrap: wrap; gap: 5px; }
    .tch-qui > span { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; padding: 2px 8px 2px 2px; border-radius: 999px; background: #f8fafc; border: 1px solid var(--bord); }
    .tch-qui i { font-size: 11px; }
    .tch-filtre { display: flex; gap: 6px; margin-left: auto; }
    .tch-filtre a { font-size: 12px; font-weight: 700; padding: 5px 11px; border-radius: 999px; background: #f1f5f9; color: #475569; text-decoration: none; }
    .tch-filtre a.on { background: #dbeafe; color: var(--bleu); }
    .tch-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
    .tch-rejet { position: relative; }
    .tch-rejet > summary { list-style: none; }
    .tch-rejet > summary::-webkit-details-marker { display: none; }
    .tch-rejet-boite { position: absolute; right: 0; top: calc(100% + 6px); z-index: 20; width: 300px; background: #fff; border: 1px solid var(--bord); border-radius: 12px; box-shadow: 0 18px 40px -18px rgba(15,23,42,.45); padding: 12px; text-align: left; }
    .content-wrapper .tch-actions .tch-rejet-boite { width: 300px !important; max-width: none !important; }
    .tch-rejet-boite .gv-champ { margin-bottom: 8px; }
    .content-wrapper .tch-rejet-boite select, .content-wrapper .tch-rejet-boite textarea, .content-wrapper .tch-rejet-boite button { width: 100% !important; }
    .gv-defile.tch-visible { overflow: visible; }
    @media (max-width: 1100px) { .gv-defile.tch-visible { overflow-x: auto; } }

    /* Fenêtre de détail d'une pièce */
    .tch-voile { position: fixed; inset: 0; background: rgba(15,23,42,.45); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
    .tch-voile.ouvert { display: flex; }
    .content-wrapper .tch-voile > .tch-fenetre { width: min(920px, 100%) !important; max-width: 920px !important; }
    .tch-fenetre { background: #fff; border-radius: 16px; width: min(920px, 100%); max-height: 85vh; display: flex; flex-direction: column; box-shadow: 0 30px 60px -20px rgba(15,23,42,.5); }
    .tch-fenetre header { display: flex; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid var(--bord); }
    .tch-fenetre header h3 { font-size: 15px !important; font-weight: 800 !important; margin: 0 !important; }
    .tch-fenetre header button { margin-left: auto; border: 0; background: #f1f5f9; border-radius: 8px; width: 32px; height: 32px; cursor: pointer; }
    .tch-fenetre .corps { overflow: auto; }
    .tch-fenetre footer { padding: 12px 18px; border-top: 1px solid var(--bord); display: flex; gap: 8px; justify-content: flex-end; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Tâches <span style="color:#2563eb">& validations</span>'])

            <div class="content-wrapper">
                <div class="gv">
                    @php
                        $libelles = [
                            'mes-taches'  => ['fa-list-check', 'Mes tâches'],
                            'confiees'    => ['fa-paper-plane', 'Tâches confiées'],
                            'validations' => ['fa-stamp', 'Validations'],
                        ];
                        $nom = fn ($u) => $u ? trim($u->name . ' ' . $u->last_name) : 'Utilisateur supprimé';
                        $initiales = fn ($u) => $u ? mb_strtoupper(mb_substr($u->name ?? '?', 0, 1) . mb_substr($u->last_name ?? '', 0, 1)) : '?';
                    @endphp

                    <nav class="gv-onglets gv-flex" aria-label="Sections">
                        @foreach($permis as $cle)
                            <a href="{{ route('admin.taches', ['onglet' => $cle]) }}" class="{{ $onglet === $cle ? 'on' : '' }}">
                                <i class="fa-solid {{ $libelles[$cle][0] }}"></i> {{ $libelles[$cle][1] }}
                                @if($compteurs[$cle] > 0)
                                    <span class="compte {{ $cle === 'validations' ? 'alerte' : '' }}">{{ $compteurs[$cle] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </nav>

                    @if(session('success'))
                        <div class="gv-alerte ok"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation"></i> {{ $errors->first() }}</div>
                    @endif

                    @if($onglet === 'mes-taches')
                        {{-- ================= MES TÂCHES ================= --}}
                        <div class="gv-carte">
                            <div class="gv-carte-tete gv-flex">
                                <div>
                                    <h2>Les tâches qui me sont confiées</h2>
                                    <small>Indiquez où vous en êtes : la personne qui vous l'a confiée le voit aussitôt.</small>
                                </div>
                                <div class="tch-filtre">
                                    @foreach(['actives' => 'À traiter', 'terminees' => 'Terminées', 'toutes' => 'Toutes'] as $cle => $lib)
                                        <a href="{{ route('admin.taches', ['onglet' => 'mes-taches', 'voir' => $cle]) }}" class="{{ $filtre === $cle ? 'on' : '' }}">{{ $lib }}</a>
                                    @endforeach
                                </div>
                            </div>
                            @if($taches->isEmpty())
                                <div class="gv-vide">
                                    <i class="fa-solid fa-mug-hot"></i>
                                    <h3>{{ $filtre === 'actives' ? 'Rien à faire pour le moment' : 'Aucune tâche' }}</h3>
                                    <p>Les tâches que l'on vous confie apparaîtront ici.</p>
                                </div>
                            @else
                                <div class="gv-defile">
                                    <table class="gv-table">
                                        <thead><tr><th>Tâche</th><th style="width:170px">Confiée par</th><th style="width:120px">Échéance</th><th style="width:270px" class="droite">Avancement</th></tr></thead>
                                        <tbody>
                                        @foreach($taches as $t)
                                            @php
                                                $mien = $t->assignees->firstWhere('id', auth()->id())?->pivot->status ?? 'pending';
                                                $retard = $t->due_date && $t->due_date->isPast() && !$t->due_date->isToday() && $mien !== 'completed';
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="tch-titre"><span class="tch-prio {{ $t->priority }}" title="Priorité {{ mb_strtolower($priorites[$t->priority] ?? '') }}"></span>{{ $t->title }}
                                                        @if($t->file_path)
                                                            <a href="{{ \Illuminate\Support\Facades\Storage::url($t->file_path) }}" target="_blank" title="Pièce jointe" style="color:#64748b"><i class="fa-solid fa-paperclip"></i></a>
                                                        @endif
                                                    </div>
                                                    @if($t->description)<div class="tch-desc">{{ $t->description }}</div>@endif
                                                </td>
                                                <td>
                                                    <div style="display:flex;align-items:center;gap:8px"><span class="gv-avatar petit">{{ $initiales($t->creator) }}</span>{{ $nom($t->creator) }}</div>
                                                    <div class="muet">le {{ $t->created_at->format('d/m/Y') }}</div>
                                                </td>
                                                <td class="{{ $retard ? 'tch-retard' : '' }}">
                                                    {{ $t->due_date ? $t->due_date->format('d/m/Y') : '—' }}
                                                    @if($retard)<div style="font-size:11px">En retard</div>@endif
                                                </td>
                                                <td class="droite">
                                                    <form method="POST" action="{{ route('admin.tasks.statut', $t->id) }}" class="tch-seg">
                                                        @csrf @method('PATCH')
                                                        @foreach($statuts as $code => $lib)
                                                            <button type="submit" name="statut" value="{{ $code }}" class="{{ $mien === $code ? 'on ' . $code : '' }}">{{ $lib }}</button>
                                                        @endforeach
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                    @elseif($onglet === 'confiees')
                        {{-- ================= TÂCHES CONFIÉES ================= --}}
                        <div class="tch-grille">
                            <div class="gv-carte">
                                <div class="gv-carte-tete"><h2><i class="fa-solid fa-paper-plane" style="color:#2563eb"></i>&nbsp; Confier une tâche</h2></div>
                                <form method="POST" action="{{ route('admin.tasks.store') }}" enctype="multipart/form-data" class="gv-carte-corps tch-form">
                                    @csrf
                                    <div class="gv-champ">
                                        <label for="t-titre">Tâche</label>
                                        <input id="t-titre" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Ex. : rapprochement bancaire de novembre">
                                    </div>
                                    <div class="gv-champ">
                                        <label>Pour</label>
                                        <div class="tch-personnes">
                                            @forelse($membres as $m)
                                                <input type="checkbox" name="assigned_to[]" value="{{ $m->id }}" id="p-{{ $m->id }}" @checked(in_array($m->id, old('assigned_to', [])))>
                                                <label for="p-{{ $m->id }}"><span class="gv-avatar petit">{{ $initiales($m) }}</span>{{ $nom($m) }}</label>
                                            @empty
                                                <span class="muet">Aucun membre dans cette entreprise.</span>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="tch-deux">
                                        <div class="gv-champ">
                                            <label for="t-date">Échéance</label>
                                            <input type="date" id="t-date" name="due_date" value="{{ old('due_date') }}">
                                        </div>
                                        <div class="gv-champ">
                                            <label for="t-prio">Priorité</label>
                                            <select id="t-prio" name="priority">
                                                @foreach($priorites as $code => $lib)
                                                    <option value="{{ $code }}" @selected(old('priority', 'medium') === $code)>{{ $lib }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="gv-champ">
                                        <label for="t-desc">Consignes <span style="text-transform:none;font-weight:500">(facultatif)</span></label>
                                        <textarea id="t-desc" name="description" rows="3" placeholder="Ce qu'il faut faire, où trouver les pièces…">{{ old('description') }}</textarea>
                                    </div>
                                    <div class="gv-champ">
                                        <label for="t-fichier">Pièce jointe <span style="text-transform:none;font-weight:500">(facultatif)</span></label>
                                        <input type="file" id="t-fichier" name="file">
                                    </div>
                                    <button type="submit" class="gv-btn bleu" style="width:100%;justify-content:center"><i class="fa-solid fa-paper-plane"></i> Confier la tâche</button>
                                </form>
                            </div>

                            <div class="gv-carte" style="margin-top:0">
                                <div class="gv-carte-tete"><h2>Suivi des tâches que j'ai confiées</h2></div>
                                @if($taches->isEmpty())
                                    <div class="gv-vide">
                                        <i class="fa-solid fa-clipboard-list"></i>
                                        <h3>Aucune tâche confiée</h3>
                                        <p>Utilisez le formulaire pour confier une tâche à un membre de l'équipe ; son avancement s'affichera ici.</p>
                                    </div>
                                @else
                                    <div class="gv-defile">
                                        <table class="gv-table">
                                            <thead><tr><th>Tâche</th><th>Avancement par personne</th><th style="width:110px">Échéance</th><th style="width:60px"></th></tr></thead>
                                            <tbody>
                                            @foreach($taches as $t)
                                                @php $retard = $t->due_date && $t->due_date->isPast() && !$t->due_date->isToday() && $t->status !== 'completed'; @endphp
                                                <tr>
                                                    <td>
                                                        <div class="tch-titre"><span class="tch-prio {{ $t->priority }}" title="Priorité {{ mb_strtolower($priorites[$t->priority] ?? '') }}"></span>{{ $t->title }}
                                                            @if($t->file_path)<a href="{{ \Illuminate\Support\Facades\Storage::url($t->file_path) }}" target="_blank" title="Pièce jointe" style="color:#64748b"><i class="fa-solid fa-paperclip"></i></a>@endif
                                                        </div>
                                                        @if($t->description)<div class="tch-desc">{{ $t->description }}</div>@endif
                                                    </td>
                                                    <td>
                                                        <div class="tch-qui">
                                                            @foreach($t->assignees as $a)
                                                                @php $s = $a->pivot->status; @endphp
                                                                <span title="{{ $statuts[$s] ?? '' }}">
                                                                    <span class="gv-avatar petit" style="width:22px;height:22px;flex-basis:22px;font-size:9px">{{ $initiales($a) }}</span>
                                                                    {{ $a->name }}
                                                                    @if($s === 'completed')<i class="fa-solid fa-circle-check" style="color:#16a34a"></i>
                                                                    @elseif($s === 'in_progress')<i class="fa-solid fa-spinner" style="color:#2563eb"></i>
                                                                    @else<i class="fa-regular fa-clock" style="color:#d97706"></i>@endif
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td class="{{ $retard ? 'tch-retard' : '' }}">{{ $t->due_date ? $t->due_date->format('d/m/Y') : '—' }}</td>
                                                    <td class="droite">
                                                        <form method="POST" action="{{ route('admin.tasks.destroy', $t->id) }}" onsubmit="return confirm('Supprimer cette tâche ?')">
                                                            @csrf @method('DELETE')
                                                            <button class="gv-btn rouge petit icone" title="Supprimer la tâche"><i class="fa-solid fa-trash-can"></i></button>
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

                    @else
                        {{-- ================= VALIDATIONS ================= --}}
                        <div class="gv-carte">
                            <div class="gv-carte-tete">
                                <div>
                                    <h2>Écritures en attente de validation</h2>
                                    <small>Saisies par des collaborateurs sans droit de validation : relisez, puis validez ou rejetez.</small>
                                </div>
                            </div>
                            @if($enAttente->isEmpty())
                                <div class="gv-vide">
                                    <i class="fa-solid fa-clipboard-check"></i>
                                    <h3>Tout est validé</h3>
                                    <p>Aucune écriture n'attend votre validation.</p>
                                </div>
                            @else
                                <div class="gv-defile tch-visible">
                                    <table class="gv-table">
                                        <thead><tr><th>Pièce</th><th>Libellé</th><th class="droite">Montant</th><th>Saisie par</th><th class="droite" style="width:330px">Décision</th></tr></thead>
                                        <tbody>
                                        @foreach($enAttente as $a)
                                            @php $p = $pieces[$a->id] ?? []; @endphp
                                            <tr>
                                                <td>
                                                    <div style="font-weight:700">N° {{ $p['numero'] ?? '—' }}</div>
                                                    <div class="muet">{{ $p['date'] ?? '' }} @if(!empty($p['journal']))· {{ $p['journal'] }}@endif</div>
                                                </td>
                                                <td>{{ $p['libelle'] ?? '—' }}<div class="muet">{{ $p['lignes'] ?? 0 }} ligne{{ ($p['lignes'] ?? 0) > 1 ? 's' : '' }}</div></td>
                                                <td class="droite" style="font-weight:700;white-space:nowrap">{{ number_format($p['montant'] ?? 0, 0, ',', ' ') }}</td>
                                                <td>{{ $nom($a->requester) }}<div class="muet">le {{ $a->created_at->format('d/m/Y à H:i') }}</div></td>
                                                <td>
                                                    <div class="tch-actions gv-flex">
                                                        <button type="button" class="gv-btn clair petit" data-detail="{{ route('admin.approvals.details', $a->id) }}" data-modifier="{{ route('accounting_entry_real', ['approval_edit' => $a->id]) }}" data-numero="{{ $p['numero'] ?? '' }}"><i class="fa-solid fa-eye"></i> Voir</button>
                                                        <form method="POST" action="{{ route('admin.approvals.approve', $a->id) }}">
                                                            @csrf
                                                            <button class="gv-btn vert petit"><i class="fa-solid fa-check"></i> Valider</button>
                                                        </form>
                                                        <details class="tch-rejet">
                                                            <summary class="gv-btn rouge petit"><i class="fa-solid fa-xmark"></i> Rejeter</summary>
                                                            <form method="POST" action="{{ route('admin.approvals.reject', $a->id) }}" class="tch-rejet-boite">
                                                                @csrf
                                                                <div class="gv-champ">
                                                                    <label>Motif du rejet</label>
                                                                    <select name="comment" required>
                                                                        <option>Libellé incorrect</option>
                                                                        <option>Comptes incorrects</option>
                                                                        <option>Comptes imprécis</option>
                                                                        <option>Montant erroné</option>
                                                                        <option>Pièce justificative manquante</option>
                                                                    </select>
                                                                </div>
                                                                <div class="gv-champ">
                                                                    <label>Précision <span style="text-transform:none;font-weight:500">(facultatif)</span></label>
                                                                    <textarea name="precision" rows="2" maxlength="500"></textarea>
                                                                </div>
                                                                <button class="gv-btn rouge petit" style="width:100%;justify-content:center;background:#b91c1c;color:#fff">Confirmer le rejet</button>
                                                            </form>
                                                        </details>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div class="gv-carte">
                            <div class="gv-carte-tete"><h2>Dernières décisions</h2><small>20 plus récentes</small></div>
                            @if($historique->isEmpty())
                                <div class="gv-vide" style="padding:26px"><p>Aucune décision pour le moment.</p></div>
                            @else
                                <div class="gv-defile">
                                    <table class="gv-table">
                                        <thead><tr><th>Pièce</th><th>Saisie par</th><th>Décidé par</th><th>Le</th><th>Décision</th></tr></thead>
                                        <tbody>
                                        @foreach($historique as $h)
                                            @php $p = $pieces[$h->id] ?? []; @endphp
                                            <tr>
                                                <td><strong>N° {{ $p['numero'] ?? ($h->data['n_saisie'] ?? '—') }}</strong> <span class="muet">{{ $p['libelle'] ?? '' }}</span></td>
                                                <td>{{ $nom($h->requester) }}</td>
                                                <td>{{ $h->handler ? $nom($h->handler) : '—' }}</td>
                                                <td class="muet">{{ $h->updated_at->format('d/m/Y H:i') }}</td>
                                                <td>
                                                    @if($h->status === 'approved')
                                                        <span class="gv-pastille c-vert"><i class="fa-solid fa-check"></i> Validée</span>
                                                    @else
                                                        <span class="gv-pastille c-rouge" title="{{ $h->comment }}"><i class="fa-solid fa-xmark"></i> Rejetée</span>
                                                        @if($h->comment)<div class="muet">{{ $h->comment }}</div>@endif
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div class="tch-voile" id="tchVoile" role="dialog" aria-modal="true" aria-labelledby="tchTitre">
                            <div class="tch-fenetre">
                                <header><h3 id="tchTitre">Pièce</h3><button type="button" data-fermer aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button></header>
                                <div class="corps" id="tchCorps"></div>
                                <footer>
                                    <button type="button" class="gv-btn clair" data-fermer>Fermer</button>
                                    <a href="#" class="gv-btn bleu" id="tchModifier"><i class="fa-solid fa-pen"></i> Corriger la saisie</a>
                                </footer>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

@if($onglet === 'validations')
<script>
(function () {
    var voile = document.getElementById('tchVoile');
    var corps = document.getElementById('tchCorps');
    var titre = document.getElementById('tchTitre');
    var nombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
    function echapper(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
    function fermer() { voile.classList.remove('ouvert'); }
    voile.querySelectorAll('[data-fermer]').forEach(function (b) { b.addEventListener('click', fermer); });
    voile.addEventListener('click', function (e) { if (e.target === voile) fermer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermer(); });

    document.querySelectorAll('[data-detail]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            titre.textContent = 'Pièce n° ' + bouton.getAttribute('data-numero');
            document.getElementById('tchModifier').href = bouton.getAttribute('data-modifier');
            corps.innerHTML = '<div class="gv-vide" style="padding:30px"><p>Chargement…</p></div>';
            voile.classList.add('ouvert');
            fetch(bouton.getAttribute('data-detail'), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.success) { corps.innerHTML = '<div class="gv-vide" style="padding:30px"><p>' + echapper(d.message || 'Détail indisponible.') + '</p></div>'; return; }
                    var td = 0, tc = 0, lignes = '';
                    d.ecritures.forEach(function (e) {
                        td += parseFloat(e.debit || 0); tc += parseFloat(e.credit || 0);
                        var compte = e.plan_comptable ? e.plan_comptable.numero_de_compte + ' — ' + e.plan_comptable.intitule : '—';
                        var tiers = e.plan_tiers ? e.plan_tiers.numero_de_tiers + ' — ' + e.plan_tiers.intitule : '';
                        lignes += '<tr><td>' + echapper(compte) + (tiers ? '<div class="muet">' + echapper(tiers) + '</div>' : '') + '</td>'
                            + '<td>' + echapper(e.description_operation || '') + '</td>'
                            + '<td class="droite">' + (parseFloat(e.debit) ? nombre.format(e.debit) : '') + '</td>'
                            + '<td class="droite">' + (parseFloat(e.credit) ? nombre.format(e.credit) : '') + '</td></tr>';
                    });
                    corps.innerHTML = '<table class="gv-table"><thead><tr><th>Compte</th><th>Libellé</th><th class="droite">Débit</th><th class="droite">Crédit</th></tr></thead><tbody>'
                        + lignes + '</tbody><tfoot><tr><td colspan="2" class="droite"><strong>Totaux</strong></td><td class="droite"><strong>' + nombre.format(td)
                        + '</strong></td><td class="droite"><strong>' + nombre.format(tc) + '</strong></td></tr></tfoot></table>';
                })
                .catch(function () { corps.innerHTML = '<div class="gv-vide" style="padding:30px"><p>Impossible de charger le détail.</p></div>'; });
        });
    });
})();
</script>
@endif
</body>
</html>
