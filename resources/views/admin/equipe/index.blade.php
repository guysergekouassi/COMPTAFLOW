<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@include('admin.equipe._styles')
<style>
    .eq-barre { display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:14px; }
    .eq-filtres { display:inline-flex; gap:6px; flex-wrap:wrap; }
    .eq-filtres button { border:1px solid var(--bord); background:#fff; border-radius:999px; padding:6px 12px; font-size:12.5px; font-weight:700; color:#475569; }
    .eq-filtres button.on { background:var(--bleu); border-color:var(--bleu); color:#fff; }
    .eq-table { width:100%; border-collapse:separate; border-spacing:0; }
    .eq-table th { text-align:left; font-size:11px; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; font-weight:800; padding:10px 12px; border-bottom:1px solid var(--bord); background:#fbfcfe; }
    .eq-table th:first-child { border-top-left-radius:12px; } .eq-table th:last-child { border-top-right-radius:12px; text-align:right; }
    .eq-table td { padding:12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .eq-table tr:last-child td { border-bottom:0; }
    .eq-table tr:hover td { background:#f8fbff; }
    .eq-qui { display:flex; align-items:center; gap:11px; min-width:0; }
    .eq-qui strong { display:block; font-size:13.5px; }
    .eq-qui small { color:var(--gris); font-size:12px; overflow-wrap:anywhere; }
    .eq-actions { display:flex; gap:6px; justify-content:flex-end; }
    .eq-vide { text-align:center; padding:40px 20px; color:var(--gris); }
    .eq-vide i { font-size:40px; color:#bfdbfe; display:block; margin-bottom:10px; }

    .eq-hab { display:grid; grid-template-columns:280px minmax(0,1fr); gap:16px; align-items:start; }
    @media (max-width: 1000px) { .eq-hab { grid-template-columns:minmax(0,1fr); } }
    .eq-liste { padding:12px; position:sticky; top:80px; }
    .eq-liste .eq-recherche { max-width:none; margin-bottom:8px; }
    .eq-personne { display:flex; align-items:center; gap:10px; width:100%; border:0; background:transparent; padding:9px 10px; border-radius:11px; text-align:left; }
    .eq-personne:hover { background:#f1f5f9; }
    .eq-personne.on { background:#e8effc; }
    .eq-personne .eq-avatar { width:32px; height:32px; flex-basis:32px; font-size:11.5px; }
    .eq-personne strong { display:block; font-size:13px; color:var(--encre); }
    .eq-personne small { font-size:11.5px; color:var(--gris); }
    .eq-editeur-tete { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
    .eq-editeur-tete h3 { font-size:17px !important; font-weight:800 !important; margin:0 !important; }
    .eq-mode { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px; }
    .eq-mode label { border:1.5px solid var(--bord); border-radius:12px; padding:12px 14px; cursor:pointer; display:flex; gap:10px; align-items:flex-start; margin:0; }
    .eq-mode label:has(input:checked) { border-color:var(--bleu2); background:#f5f8ff; }
    .eq-mode input { margin-top:3px; accent-color:var(--bleu2); }
    .eq-mode strong { display:block; } .eq-mode small { color:var(--gris); }
    .eq-protege { background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px; padding:14px; color:#475569; margin-bottom:14px; }
    .eq-pied { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:14px; border-top:1px solid var(--bord); }
    .eq-libres { margin-top:14px; font-size:12.5px; color:var(--gris); background:#f8fafc; border-radius:12px; padding:12px 14px; }
    .eq-libres b { color:#334155; }

    .eq-creer { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:16px; align-items:start; }
    @media (max-width: 1100px) { .eq-creer { grid-template-columns:minmax(0,1fr); } }
    .eq-titre { font-size:15px !important; font-weight:800 !important; margin:0 0 4px !important; display:flex; align-items:center; gap:8px; }
    .eq-sous { color:var(--gris); margin:0 0 14px; }
    .eq-types { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-bottom:18px; }
    @media (max-width: 760px) { .eq-types { grid-template-columns:minmax(0,1fr); } }
    .eq-type { border:1.5px solid var(--bord); border-radius:14px; padding:14px; cursor:pointer; display:block; margin:0; position:relative; }
    .eq-type input { position:absolute; opacity:0; }
    .eq-type:has(input:checked) { border-color:var(--bleu2); background:#f5f8ff; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
    .eq-type i { width:34px; height:34px; display:grid; place-items:center; border-radius:10px; background:#eff6ff; color:var(--bleu); margin-bottom:8px; }
    .eq-type strong { display:block; font-size:14px; }
    .eq-type small { color:var(--gris); font-size:12px; }
    .eq-champs { display:grid; grid-template-columns:1fr 1fr; gap:12px 14px; }
    @media (max-width: 760px) { .eq-champs { grid-template-columns:minmax(0,1fr); } }
    .eq-champ label { display:block; font-weight:700; font-size:12.5px; color:#334155; margin-bottom:5px; }
    .eq-champ label .req { color:#dc2626; }
    .eq-champ input { width:100%; border:1px solid var(--bord); border-radius:10px; padding:9px 12px; font-size:13.5px; background:#fff; outline:none; }
    .eq-champ input:focus { border-color:#93c5fd; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .eq-champ input.err { border-color:#f87171; }
    .eq-champ .eq-erreur { color:#b91c1c; font-size:12px; margin-top:4px; }
    .eq-champ .eq-aide { color:var(--gris); font-size:11.5px; margin-top:4px; }
    .eq-mdp { position:relative; }
    .eq-mdp input { padding-right:76px; }
    .eq-mdp .eq-mdp-btns { position:absolute; right:6px; top:50%; transform:translateY(-50%); display:flex; gap:2px; }
    .eq-mdp-btns button { border:0; background:transparent; color:#64748b; width:30px; height:30px; border-radius:8px; }
    .eq-mdp-btns button:hover { background:#f1f5f9; color:var(--bleu); }
    .eq-force { height:5px; border-radius:999px; background:#e2e8f0; margin-top:6px; overflow:hidden; }
    .eq-force span { display:block; height:100%; width:0; background:#ef4444; transition:.2s; }
    .eq-resume { position:sticky; top:80px; }
    .eq-resume dl { margin:0; } .eq-resume dt { font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; font-weight:800; margin-top:12px; }
    .eq-resume dd { margin:2px 0 0; font-weight:700; }
    .eq-leurre { position:absolute !important; left:-9999px !important; width:1px !important; height:1px !important; opacity:0 !important; }

    .eq-modale { position:fixed; inset:0; background:rgba(15,23,42,.45); display:none; align-items:center; justify-content:center; z-index:2000; padding:16px; }
    .eq-modale.ouverte { display:flex; }
    .eq-modale > div { background:#fff; border-radius:16px; padding:20px; width:100%; max-width:480px; box-shadow:0 30px 60px -20px rgba(15,23,42,.5); }
    .eq-modale h3 { font-size:16px !important; font-weight:800 !important; margin:0 0 14px !important; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
    @include('components.sidebar')
    <div class="layout-page">
        @include('components.header', ['page_title' => 'Équipe & <span class="text-gradient">accès</span>'])
        <div class="content-wrapper">
        <div class="eq-page">
        <div class="eq">
            <div class="eq-tete">
                <div>
                    <p>
                        @if($entreprise)
                            <span class="eq-entreprise"><i class="fa-solid fa-building"></i> {{ $entreprise->company_name }}</span>
                            &nbsp;{{ $lignes->count() }} membre(s) — seules les personnes de cette entreprise apparaissent ici.
                        @else
                            Ouvrez une comptabilité pour gérer son équipe.
                        @endif
                    </p>
                </div>
                <nav class="eq-onglets" role="tablist" aria-label="Sections de l'équipe">
                    @if(isset($onglets['membres']))
                        <button type="button" role="tab" data-onglet="membres" class="{{ $onglet === 'membres' ? 'on' : '' }}"><i class="fa-solid fa-users"></i> Membres <span class="eq-pastille">{{ $lignes->count() }}</span></button>
                    @endif
                    @if(isset($onglets['habilitations']))
                        <button type="button" role="tab" data-onglet="habilitations" class="{{ $onglet === 'habilitations' ? 'on' : '' }}"><i class="fa-solid fa-shield-halved"></i> Habilitations</button>
                    @endif
                    @if(isset($onglets['ajouter']))
                        <button type="button" role="tab" data-onglet="ajouter" class="{{ $onglet === 'ajouter' ? 'on' : '' }}"><i class="fa-solid fa-user-plus"></i> Ajouter un utilisateur</button>
                    @endif
                </nav>
            </div>

            @if(session('success'))<div class="eq-alerte ok"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>@endif
            @if(session('error'))<div class="eq-alerte ko"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>@endif

            {{-- ============ MEMBRES ============ --}}
            @if(isset($onglets['membres']))
            <div class="eq-panneau" data-panneau="membres" @if($onglet !== 'membres') hidden @endif>
                <div class="eq-carte">
                    <div class="eq-barre">
                        <div class="eq-recherche">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" id="eqFiltreMembres" placeholder="Rechercher par nom ou email…" autocomplete="off">
                        </div>
                        <div class="eq-filtres" id="eqFiltresStatut">
                            <button type="button" class="on" data-statut="">Tous</button>
                            <button type="button" data-statut="actif">Actifs</button>
                            <button type="button" data-statut="suspendu">Suspendus</button>
                            <button type="button" data-statut="desactive">Désactivés</button>
                        </div>
                        @if(isset($onglets['ajouter']))
                            <button type="button" class="eq-btn eq-btn-bleu" data-aller="ajouter" style="margin-left:auto"><i class="fa-solid fa-user-plus"></i> Ajouter</button>
                        @endif
                    </div>

                    @if($lignes->isEmpty())
                        <div class="eq-vide"><i class="fa-solid fa-users-slash"></i>Aucun membre dans cette entreprise pour l'instant.</div>
                    @else
                    <div style="overflow-x:auto">
                    <table class="eq-table" id="eqTableMembres">
                        <thead><tr><th>Membre</th><th>Rôle</th><th>Statut</th><th>Accès</th><th>Dernière activité</th><th>Actions</th></tr></thead>
                        <tbody>
                        @foreach($lignes as $l)
                            @php $u = $l['user']; @endphp
                            <tr data-statut="{{ $l['statut'] }}" data-texte="{{ mb_strtolower($u->name . ' ' . $u->last_name . ' ' . $u->email_adresse) }}">
                                <td>
                                    <div class="eq-qui">
                                        <span class="eq-avatar">{{ $u->initiales }}@if($u->is_online)<span class="eq-enligne" title="En ligne"></span>@endif</span>
                                        <div style="min-width:0">
                                            <strong>{{ $u->name }} {{ $u->last_name }} @if($l['moi'])<span class="eq-muted eq-petit">(vous)</span>@endif</strong>
                                            <small>{{ $u->email_adresse }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="eq-badge eq-b-{{ $l['type'] }}">{{ $l['libelle_type'] }}</span></td>
                                <td>
                                    <span class="eq-badge eq-b-{{ $l['statut'] }}"><span class="eq-point"></span>{{ ['actif' => 'Actif', 'suspendu' => 'Suspendu', 'desactive' => 'Désactivé'][$l['statut']] }}</span>
                                    @if(!$l['rattache'])<div class="eq-muted eq-petit" style="margin-top:3px">Compte d'une autre entreprise</div>@endif
                                </td>
                                <td>{{ $l['droits']['total'] ? 'Accès total' : count($l['droits']['cles']) . ' habilitation(s)' }}</td>
                                <td class="eq-muted">
                                    @if($u->is_online)<span style="color:#16a34a;font-weight:700">En ligne</span>
                                    @elseif($l['derniere']){{ \Carbon\Carbon::parse($l['derniere'])->locale('fr')->diffForHumans() }}
                                    @else — @endif
                                </td>
                                <td>
                                    <div class="eq-actions">
                                        @if(isset($onglets['habilitations']))
                                            <button type="button" class="eq-btn eq-btn-clair eq-ico" title="Habilitations" aria-label="Habilitations de {{ $u->name }}" data-aller="habilitations" data-utilisateur="{{ $u->id }}"><i class="fa-solid fa-shield-halved"></i></button>
                                        @endif
                                        @if(auth()->user()->hasPermission('admin.access'))
                                            <a class="eq-btn eq-btn-clair eq-ico" title="Contrôle d'accès" aria-label="Contrôle d'accès de {{ $u->name }}" href="{{ route('admin.access', ['utilisateur' => $u->id]) }}"><i class="fa-solid fa-lock"></i></a>
                                        @endif
                                        @if($l['modifiable'])
                                            <button type="button" class="eq-btn eq-btn-clair eq-ico" title="Modifier" aria-label="Modifier {{ $u->name }}"
                                                    data-modifier="{{ route('users.update', $u->id) }}" data-prenom="{{ $u->name }}" data-nom="{{ $u->last_name }}" data-email="{{ $u->email_adresse }}"><i class="fa-solid fa-pen"></i></button>
                                            <form method="POST" action="{{ route('users.destroy', $u->id) }}" onsubmit="return confirm('Supprimer définitivement le compte de {{ addslashes($u->name . ' ' . $u->last_name) }} ?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="eq-btn eq-btn-rouge eq-ico" title="Supprimer" aria-label="Supprimer {{ $u->name }}"><i class="fa-solid fa-trash-can"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    </div>
                    <p class="eq-vide" id="eqAucunMembre" hidden>Aucun membre ne correspond à ce filtre.</p>
                    @endif
                </div>
            </div>
            @endif

            {{-- ============ HABILITATIONS ============ --}}
            @if(isset($onglets['habilitations']))
            @php
                $editables = $lignes->map(fn ($l) => [
                    'id' => $l['user']->id,
                    'nom' => $l['user']->name . ' ' . $l['user']->last_name,
                    'email' => $l['user']->email_adresse,
                    'initiales' => $l['user']->initiales,
                    'type' => $l['type'],
                    'libelle' => $l['libelle_type'],
                    'total' => $l['droits']['total'],
                    'cles' => $l['droits']['cles'],
                    'modifiable' => $l['modifiable'],
                    'motif' => $l['moi'] ? 'Vous ne pouvez pas modifier vos propres habilitations.' : ($l['type'] === 'proprietaire' ? "Le propriétaire de la comptabilité garde toujours l'accès total." : null),
                    'url' => route('admin.habilitations.update', $l['user']->id),
                ])->values();
                $premier = $editables->firstWhere('id', $utilisateurChoisi) ?? $editables->firstWhere('modifiable', true) ?? $editables->first();
            @endphp
            <div class="eq-panneau" data-panneau="habilitations" @if($onglet !== 'habilitations') hidden @endif>
                @if($editables->isEmpty())
                    <div class="eq-carte eq-vide"><i class="fa-solid fa-shield-halved"></i>Aucun membre à habiliter.</div>
                @else
                <div class="eq-hab">
                    <div class="eq-carte eq-liste">
                        <div class="eq-recherche"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="eqFiltrePersonnes" placeholder="Rechercher un membre…" autocomplete="off"></div>
                        @foreach($editables as $e)
                            <button type="button" class="eq-personne {{ $premier && $premier['id'] === $e['id'] ? 'on' : '' }}" data-personne="{{ $e['id'] }}" data-texte="{{ mb_strtolower($e['nom'] . ' ' . $e['email']) }}">
                                <span class="eq-avatar">{{ $e['initiales'] }}</span>
                                <span style="min-width:0"><strong>{{ $e['nom'] }}</strong><small>{{ $e['total'] ? 'Accès total' : count($e['cles']) . ' habilitation(s)' }} · {{ $e['libelle'] }}</small></span>
                            </button>
                        @endforeach
                    </div>

                    <form class="eq-carte" id="eqEditeur" method="POST" action="{{ $premier['url'] ?? '#' }}">
                        @csrf @method('PUT')
                        <div class="eq-editeur-tete">
                            <div>
                                <h3 id="eqEdNom">{{ $premier['nom'] ?? '' }}</h3>
                                <span class="eq-muted" id="eqEdEmail">{{ $premier['email'] ?? '' }}</span>
                            </div>
                            <span class="eq-badge" id="eqEdType"></span>
                        </div>
                        <div class="eq-protege" id="eqEdProtege" hidden></div>
                        <div id="eqEdCorps">
                            <div class="eq-mode">
                                <label><input type="radio" name="acces" value="total"><span><strong>Accès total</strong><small>Toutes les pages de la comptabilité, présentes et futures.</small></span></label>
                                <label><input type="radio" name="acces" value="personnalise"><span><strong>Accès personnalisé</strong><small>Uniquement les pages cochées ci-dessous.</small></span></label>
                            </div>
                            <div id="eqEdGrille">
                                @include('admin.equipe._grille', ['id' => 'eqGrilleHab', 'cochees' => [], 'limite' => $mesDroits['total'] ? null : $mesDroits['cles']])
                            </div>
                            <div class="eq-pied">
                                <button type="submit" class="eq-btn eq-btn-bleu"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les habilitations</button>
                            </div>
                        </div>
                        @if(!empty($pagesLibres))
                        <div class="eq-libres">
                            <b>Pages ouvertes à tous les membres</b> (aucune habilitation requise) :
                            @foreach($pagesLibres as $section => $libres)
                                {{ $section }} — {{ implode(', ', $libres) }}@if(!$loop->last) ; @endif
                            @endforeach
                        </div>
                        @endif
                    </form>
                </div>
                <script>window.eqMembres = @json($editables); window.eqPremier = @json($premier['id'] ?? null);</script>
                @endif
            </div>
            @endif

            {{-- ============ AJOUTER ============ --}}
            @if(isset($onglets['ajouter']))
            @php $typeChoisi = old('type', request('type', 'administrateur')); if (!isset($types[$typeChoisi])) $typeChoisi = 'administrateur'; @endphp
            <div class="eq-panneau" data-panneau="ajouter" @if($onglet !== 'ajouter') hidden @endif>
                @if(!$entreprise)
                    <div class="eq-carte eq-vide"><i class="fa-solid fa-building"></i>Ouvrez une comptabilité pour y ajouter un utilisateur.</div>
                @else
                <form method="POST" action="{{ route('admin.admins.store') }}" autocomplete="off" id="eqFormCreer" novalidate>
                    @csrf
                    {{-- Leurres : le navigateur y range ses identifiants enregistrés au lieu des vrais champs. --}}
                    <input type="text" name="username" class="eq-leurre" tabindex="-1" aria-hidden="true" autocomplete="username">
                    <input type="password" name="password" class="eq-leurre" tabindex="-1" aria-hidden="true" autocomplete="current-password">

                    @if($errors->any() && old('type'))
                        <div class="eq-alerte ko"><i class="fa-solid fa-circle-exclamation"></i><div>Le compte n'a pas été créé :<ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div></div>
                    @endif

                    <div class="eq-creer">
                        <div>
                            <div class="eq-carte">
                                <h3 class="eq-titre"><i class="fa-solid fa-id-badge" style="color:#2563eb"></i> Type de compte</h3>
                                <p class="eq-sous">Ce que la personne pourra faire dans {{ $entreprise->company_name }}.</p>
                                <div class="eq-types">
                                    <label class="eq-type"><input type="radio" name="type" value="administrateur" {{ $typeChoisi === 'administrateur' ? 'checked' : '' }}>
                                        <i class="fa-solid fa-user-shield"></i><strong>Administrateur</strong><small>Accès total à la comptabilité, équipe comprise.</small></label>
                                    <label class="eq-type"><input type="radio" name="type" value="admin_secondaire" {{ $typeChoisi === 'admin_secondaire' ? 'checked' : '' }}>
                                        <i class="fa-solid fa-user-gear"></i><strong>Admin secondaire</strong><small>Administre, mais seulement les pages que vous cochez.</small></label>
                                    <label class="eq-type"><input type="radio" name="type" value="collaborateur" {{ $typeChoisi === 'collaborateur' ? 'checked' : '' }}>
                                        <i class="fa-solid fa-user-pen"></i><strong>Comptable / collaborateur</strong><small>Travaille sur les pages que vous cochez.</small></label>
                                </div>

                                <h3 class="eq-titre"><i class="fa-solid fa-user" style="color:#2563eb"></i> Identité et connexion</h3>
                                <p class="eq-sous">Le mot de passe est provisoire : communiquez-le à la personne, elle le changera depuis son profil.</p>
                                <div class="eq-champs">
                                    <div class="eq-champ"><label for="eqPrenom">Prénom <span class="req">*</span></label>
                                        <input id="eqPrenom" name="prenom" value="{{ old('prenom') }}" maxlength="255" required autocomplete="off" class="{{ $errors->has('prenom') ? 'err' : '' }}" placeholder="Ex. Aminata">
                                        @error('prenom')<div class="eq-erreur">{{ $message }}</div>@enderror</div>
                                    <div class="eq-champ"><label for="eqNom">Nom <span class="req">*</span></label>
                                        <input id="eqNom" name="nom" value="{{ old('nom') }}" maxlength="255" required autocomplete="off" class="{{ $errors->has('nom') ? 'err' : '' }}" placeholder="Ex. Koffi">
                                        @error('nom')<div class="eq-erreur">{{ $message }}</div>@enderror</div>
                                    <div class="eq-champ" style="grid-column:1/-1"><label for="eqCourriel">Adresse email <span class="req">*</span></label>
                                        <input id="eqCourriel" type="email" name="nouveau_courriel" value="{{ old('nouveau_courriel') }}" maxlength="191" required
                                               autocomplete="off" autocapitalize="off" spellcheck="false" readonly data-sans-autofill
                                               class="{{ $errors->has('nouveau_courriel') ? 'err' : '' }}" placeholder="prenom.nom@entreprise.ci">
                                        @error('nouveau_courriel')<div class="eq-erreur">{{ $message }}</div>@enderror</div>
                                    <div class="eq-champ"><label for="eqSecret">Mot de passe provisoire <span class="req">*</span></label>
                                        <div class="eq-mdp">
                                            <input id="eqSecret" type="password" name="nouveau_secret" minlength="10" maxlength="191" required autocomplete="new-password" readonly data-sans-autofill class="{{ $errors->has('nouveau_secret') ? 'err' : '' }}">
                                            <span class="eq-mdp-btns">
                                                <button type="button" id="eqGenerer" title="Générer un mot de passe" aria-label="Générer un mot de passe"><i class="fa-solid fa-wand-magic-sparkles"></i></button>
                                                <button type="button" id="eqVoir" title="Afficher" aria-label="Afficher le mot de passe"><i class="fa-solid fa-eye"></i></button>
                                            </span>
                                        </div>
                                        <div class="eq-force"><span id="eqForce"></span></div>
                                        <div class="eq-aide">10 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.</div>
                                        @error('nouveau_secret')<div class="eq-erreur">{{ $message }}</div>@enderror</div>
                                    <div class="eq-champ"><label for="eqSecret2">Confirmation <span class="req">*</span></label>
                                        <input id="eqSecret2" type="password" name="nouveau_secret_confirmation" maxlength="191" required autocomplete="new-password" readonly data-sans-autofill>
                                        <div class="eq-erreur" id="eqDiff" hidden>Les deux mots de passe ne correspondent pas.</div></div>
                                </div>
                            </div>

                            <div class="eq-carte" id="eqBlocHab" @if($typeChoisi === 'administrateur') hidden @endif>
                                <h3 class="eq-titre"><i class="fa-solid fa-shield-halved" style="color:#2563eb"></i> Habilitations</h3>
                                <p class="eq-sous">Les cases pré-cochées dépendent du type choisi ; ajustez-les librement.</p>
                                @error('habilitations')<div class="eq-alerte ko">{{ $message }}</div>@enderror
                                @include('admin.equipe._grille', ['id' => 'eqGrilleCreer', 'cochees' => old('habilitations', $preregles[$typeChoisi] ?? []), 'limite' => $mesDroits['total'] ? null : $mesDroits['cles']])
                            </div>
                        </div>

                        <aside class="eq-carte eq-resume">
                            <h3 class="eq-titre">Récapitulatif</h3>
                            <dl>
                                <dt>Entreprise</dt><dd><i class="fa-solid fa-building" style="color:#2563eb"></i> {{ $entreprise->company_name }}</dd>
                                <dt>Type</dt><dd id="eqRecapType">{{ $types[$typeChoisi] }}</dd>
                                <dt>Accès</dt><dd id="eqRecapAcces">—</dd>
                            </dl>
                            <p class="eq-muted eq-petit" style="margin:12px 0">Le compte est toujours rattaché à l'entreprise ouverte. Pour un autre dossier, ouvrez-le depuis Mon Espace.</p>
                            <button type="submit" class="eq-btn eq-btn-bleu" style="width:100%;justify-content:center"><i class="fa-solid fa-user-plus"></i> Créer le compte</button>
                        </aside>
                    </div>
                </form>
                <script>window.eqPreregles = @json($preregles);</script>
                @endif
            </div>
            @endif

            @if(empty($onglets))
                <div class="eq-carte eq-vide"><i class="fa-solid fa-lock"></i>Vous n'avez accès à aucune section de cette page.</div>
            @endif
        </div>
        </div>
        </div>
        @include('components.footer')
    </div>
</div>
</div>

{{-- Modifier l'identité d'un membre --}}
<div class="eq-modale eq" id="eqModale" role="dialog" aria-modal="true" aria-labelledby="eqModaleTitre">
    <div>
        <h3 id="eqModaleTitre">Modifier le membre</h3>
        <form method="POST" id="eqModaleForm" autocomplete="off">
            @csrf @method('PUT')
            <div class="eq-champs">
                <div class="eq-champ"><label for="eqMPrenom">Prénom</label><input id="eqMPrenom" name="name" required maxlength="255"></div>
                <div class="eq-champ"><label for="eqMNom">Nom</label><input id="eqMNom" name="last_name" required maxlength="255"></div>
                <div class="eq-champ" style="grid-column:1/-1"><label for="eqMEmail">Adresse email</label><input id="eqMEmail" type="email" name="email_adresse" required maxlength="191" autocomplete="off"></div>
            </div>
            <div class="eq-pied">
                <button type="button" class="eq-btn eq-btn-clair" data-fermer>Annuler</button>
                <button type="submit" class="eq-btn eq-btn-bleu">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // --- Onglets : bascule instantanée, l'adresse suit (?onglet=…) ---
    const onglets = document.querySelectorAll('.eq-onglets [data-onglet]');
    function ouvrir(nom) {
        onglets.forEach(b => b.classList.toggle('on', b.dataset.onglet === nom));
        document.querySelectorAll('.eq-panneau').forEach(p => p.hidden = p.dataset.panneau !== nom);
        const url = new URL(window.location);
        url.searchParams.set('onglet', nom);
        history.replaceState(null, '', url);
    }
    onglets.forEach(b => b.addEventListener('click', () => ouvrir(b.dataset.onglet)));
    document.querySelectorAll('[data-aller]').forEach(b => b.addEventListener('click', () => {
        ouvrir(b.dataset.aller);
        if (b.dataset.utilisateur) choisir(parseInt(b.dataset.utilisateur, 10));
    }));

    // --- Grilles d'habilitations ---
    function grille(racine) {
        if (!racine) return null;
        const cases = () => racine.querySelectorAll('.eq-case:not(:disabled)');
        const maj = () => {
            racine.querySelector('.eq-n').textContent = racine.querySelectorAll('.eq-case:checked').length;
            racine.querySelectorAll('[data-groupe]').forEach(g => {
                const c = g.querySelectorAll('.eq-case:not(:disabled)'), k = g.querySelectorAll('.eq-case:not(:disabled):checked');
                const t = g.querySelector('.eq-groupe-case');
                t.checked = c.length > 0 && k.length === c.length; t.indeterminate = k.length > 0 && k.length < c.length;
            });
            racine.dispatchEvent(new Event('eq:maj'));
        };
        racine.addEventListener('change', e => {
            if (e.target.classList.contains('eq-groupe-case')) {
                e.target.closest('[data-groupe]').querySelectorAll('.eq-case:not(:disabled)').forEach(c => c.checked = e.target.checked);
            }
            maj();
        });
        racine.querySelector('.eq-grille-tout').addEventListener('click', () => { cases().forEach(c => c.checked = true); maj(); });
        racine.querySelector('.eq-grille-rien').addEventListener('click', () => { cases().forEach(c => c.checked = false); maj(); });
        racine.querySelector('.eq-grille-filtre').addEventListener('input', e => {
            const q = e.target.value.trim().toLowerCase(); let vus = 0;
            racine.querySelectorAll('[data-groupe]').forEach(g => {
                let n = 0;
                g.querySelectorAll('.eq-droit').forEach(d => { const ok = !q || d.dataset.texte.includes(q); d.hidden = !ok; n += ok; });
                g.hidden = n === 0; vus += n;
            });
            racine.querySelector('.eq-grille-vide').hidden = vus > 0;
        });
        maj();
        return {
            fixer(cles) { racine.querySelectorAll('.eq-case').forEach(c => c.checked = cles.includes(c.value)); maj(); },
            nombre() { return racine.querySelectorAll('.eq-case:checked').length; },
            racine,
        };
    }

    // --- Habilitations : un éditeur, le membre choisi à gauche ---
    const gHab = grille(document.getElementById('eqGrilleHab'));
    const membres = window.eqMembres || [];
    const ed = document.getElementById('eqEditeur');
    const libellesType = { proprietaire: 'eq-b-proprietaire', administrateur: 'eq-b-administrateur', admin_secondaire: 'eq-b-admin_secondaire', collaborateur: 'eq-b-collaborateur' };
    function modeAcces() {
        const total = ed.querySelector('input[name="acces"][value="total"]').checked;
        document.getElementById('eqEdGrille').hidden = total;
    }
    function choisir(id, sansAdresse) {
        const m = membres.find(x => x.id === id);
        if (!m || !ed) return;
        document.querySelectorAll('.eq-personne').forEach(b => b.classList.toggle('on', parseInt(b.dataset.personne, 10) === id));
        ed.action = m.url;
        document.getElementById('eqEdNom').textContent = m.nom;
        document.getElementById('eqEdEmail').textContent = m.email;
        const t = document.getElementById('eqEdType');
        t.textContent = m.libelle; t.className = 'eq-badge ' + (libellesType[m.type] || '');
        ed.querySelector('input[name="acces"][value="' + (m.total ? 'total' : 'personnalise') + '"]').checked = true;
        gHab.fixer(m.total ? [] : m.cles);
        const prot = document.getElementById('eqEdProtege');
        prot.hidden = m.modifiable; prot.textContent = m.motif || '';
        document.getElementById('eqEdCorps').hidden = !m.modifiable;
        modeAcces();
        if (!sansAdresse) { const url = new URL(window.location); url.searchParams.set('utilisateur', id); history.replaceState(null, '', url); }
    }
    if (ed) {
        ed.querySelectorAll('input[name="acces"]').forEach(r => r.addEventListener('change', modeAcces));
        document.querySelectorAll('.eq-personne').forEach(b => b.addEventListener('click', () => choisir(parseInt(b.dataset.personne, 10))));
        if (window.eqPremier) choisir(window.eqPremier, true);
        ed.addEventListener('submit', e => {
            const total = ed.querySelector('input[name="acces"][value="total"]').checked;
            if (!total && gHab.nombre() === 0) { e.preventDefault(); alert('Cochez au moins une habilitation, ou accordez l\'accès total.'); }
            if (total) ed.querySelectorAll('.eq-case').forEach(c => c.disabled = true);
        });
        document.getElementById('eqFiltrePersonnes').addEventListener('input', e => {
            const q = e.target.value.trim().toLowerCase();
            document.querySelectorAll('.eq-personne').forEach(b => b.hidden = q && !b.dataset.texte.includes(q));
        });
    }

    // --- Membres : recherche et filtre de statut ---
    const table = document.getElementById('eqTableMembres');
    if (table) {
        let statut = '';
        const filtrer = () => {
            const q = document.getElementById('eqFiltreMembres').value.trim().toLowerCase(); let n = 0;
            table.querySelectorAll('tbody tr').forEach(tr => {
                const ok = (!q || tr.dataset.texte.includes(q)) && (!statut || tr.dataset.statut === statut);
                tr.hidden = !ok; n += ok;
            });
            document.getElementById('eqAucunMembre').hidden = n > 0;
        };
        document.getElementById('eqFiltreMembres').addEventListener('input', filtrer);
        document.querySelectorAll('#eqFiltresStatut button').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('#eqFiltresStatut button').forEach(x => x.classList.toggle('on', x === b));
            statut = b.dataset.statut; filtrer();
        }));
    }

    // --- Modale « Modifier » ---
    const modale = document.getElementById('eqModale');
    document.querySelectorAll('[data-modifier]').forEach(b => b.addEventListener('click', () => {
        document.getElementById('eqModaleForm').action = b.dataset.modifier;
        document.getElementById('eqMPrenom').value = b.dataset.prenom;
        document.getElementById('eqMNom').value = b.dataset.nom;
        document.getElementById('eqMEmail').value = b.dataset.email;
        modale.classList.add('ouverte');
        document.getElementById('eqMPrenom').focus();
    }));
    modale.addEventListener('click', e => { if (e.target === modale || e.target.hasAttribute('data-fermer')) modale.classList.remove('ouverte'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') modale.classList.remove('ouverte'); });

    // --- Création ---
    const form = document.getElementById('eqFormCreer');
    if (form) {
        // Pas de remplissage automatique : les champs restent en lecture seule
        // jusqu'à ce que l'utilisateur les touche, puis on efface ce que le
        // navigateur aurait pu y glisser.
        form.querySelectorAll('[data-sans-autofill]').forEach(champ => {
            const initial = champ.defaultValue;
            const deverrouiller = () => { champ.removeAttribute('readonly'); };
            champ.addEventListener('focus', deverrouiller);
            champ.addEventListener('pointerdown', deverrouiller);
            setTimeout(() => { if (champ.value !== initial) champ.value = initial; }, 400);
        });
        const gCreer = grille(document.getElementById('eqGrilleCreer'));
        const bloc = document.getElementById('eqBlocHab');
        const libelles = { administrateur: 'Administrateur', admin_secondaire: 'Admin secondaire', collaborateur: 'Comptable / collaborateur' };
        const recap = () => {
            const type = form.querySelector('input[name="type"]:checked').value;
            document.getElementById('eqRecapType').textContent = libelles[type];
            document.getElementById('eqRecapAcces').textContent = type === 'administrateur' ? 'Accès total' : (gCreer ? gCreer.nombre() : 0) + ' habilitation(s)';
        };
        form.querySelectorAll('input[name="type"]').forEach(r => r.addEventListener('change', () => {
            bloc.hidden = r.value === 'administrateur';
            if (r.value !== 'administrateur' && gCreer) gCreer.fixer((window.eqPreregles || {})[r.value] || []);
            recap();
        }));
        if (gCreer) gCreer.racine.addEventListener('eq:maj', recap);
        recap();

        const s1 = document.getElementById('eqSecret'), s2 = document.getElementById('eqSecret2'), force = document.getElementById('eqForce');
        const noter = () => {
            const v = s1.value; let n = 0;
            if (v.length >= 10) n++; if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++; if (/\d/.test(v)) n++; if (/[^A-Za-z0-9]/.test(v)) n++;
            force.style.width = (n * 25) + '%';
            force.style.background = ['#ef4444', '#ef4444', '#f59e0b', '#eab308', '#16a34a'][n];
            document.getElementById('eqDiff').hidden = !s2.value || s1.value === s2.value;
        };
        s1.addEventListener('input', noter); s2.addEventListener('input', noter);
        document.getElementById('eqVoir').addEventListener('click', () => {
            const t = s1.type === 'password' ? 'text' : 'password'; s1.type = t; s2.type = t;
        });
        document.getElementById('eqGenerer').addEventListener('click', () => {
            const jeux = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!?#@%+='];
            const tirer = j => j[crypto.getRandomValues(new Uint32Array(1))[0] % j.length];
            let mdp = jeux.map(tirer);
            while (mdp.length < 14) mdp.push(tirer(jeux.join('')));
            mdp = mdp.sort(() => crypto.getRandomValues(new Uint32Array(1))[0] / 4294967296 - 0.5).join('');
            [s1, s2].forEach(c => { c.removeAttribute('readonly'); c.value = mdp; c.type = 'text'; });
            noter();
        });
        form.addEventListener('submit', e => {
            if (s1.value !== s2.value) { e.preventDefault(); document.getElementById('eqDiff').hidden = false; s2.focus(); }
        });
    }
})();
</script>
</body>
</html>
