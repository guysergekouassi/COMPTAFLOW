<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('user.partials.style_compte')

<style>
    .prm-entete { display: flex; align-items: center; gap: 16px; }
    .prm-logo { width: 64px; height: 64px; flex: 0 0 64px; border-radius: 14px; border: 1px solid var(--bord); background: #fff; display: grid; place-items: center; overflow: hidden; }
    .prm-logo img { width: 100%; height: 100%; object-fit: contain; }
    .prm-logo i { font-size: 24px; color: #93c5fd; }
    .prm-entete h2 { font-size: 19px !important; font-weight: 800 !important; margin: 0 !important; }
    .prm-entete p { margin: 2px 0 0; color: var(--gris); font-size: 13px; }
    .prm-liaison { border: 1px solid var(--bord); border-radius: 14px; padding: 18px; margin-bottom: 14px; }
    .prm-liaison-tete { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .prm-liaison-tete h3 { font-size: 15.5px !important; font-weight: 800 !important; margin: 0 !important; display: flex; align-items: center; gap: 8px; }
    .prm-liaison-tete p { margin: 3px 0 0; font-size: 12.5px; color: var(--gris); }
    .prm-onglet { display: none; }
    .prm-onglet.on { display: block; }
    .prm-fichier { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Paramètres'])

            <div class="content-wrapper">
                <div class="cpt">
                    @include('user.partials.flash_compte')

                    <div class="cpt-grille">
                        {{-- Navigation des sections : l'onglet ouvert est choisi par le serveur
                             (?onglet=…), le clic ne fait que changer de section sans recharger. --}}
                        <nav class="cpt-nav" aria-label="Sections des paramètres">
                            @php
                                $icones = ['entreprise' => 'fa-building', 'fiscal' => 'fa-file-invoice', 'liaison' => 'fa-link', 'compte' => 'fa-user'];
                            @endphp
                            @if($peutGererEntreprise)<small>Entreprise</small>@endif
                            @foreach($onglets as $cle => $libelle)
                                @if($cle === 'compte' && $peutGererEntreprise)<hr><small>Personnel</small>@endif
                                <a href="{{ route('user.settings', ['onglet' => $cle]) }}" data-onglet="{{ $cle }}" class="{{ $onglet === $cle ? 'on' : '' }}">
                                    <i class="fa-solid {{ $icones[$cle] }}"></i> {{ $libelle }}
                                </a>
                            @endforeach
                        </nav>

                        <div>
                            @if($peutGererEntreprise)
                            {{-- ───────── ENTREPRISE ───────── --}}
                            <section class="prm-onglet {{ $onglet === 'entreprise' ? 'on' : '' }}" id="onglet-entreprise">
                                <div class="cpt-carte">
                                    <div class="prm-entete">
                                        <div class="prm-logo">
                                            @if($company->logo_path)
                                                <img src="{{ route('compagny_information.logo', $company->id) }}" alt="Logo {{ $company->company_name }}">
                                            @else
                                                <i class="fa-solid fa-building"></i>
                                            @endif
                                        </div>
                                        <div style="min-width:0">
                                            <h2>{{ $company->company_name }}</h2>
                                            <p>{{ collect([$company->juridique_form, $company->activity, $company->city])->filter()->implode(' · ') ?: 'Fiche à compléter' }}</p>
                                        </div>
                                    </div>
                                    @if($cabinet)
                                        <div class="cpt-mention mt-3"><i class="fa-solid fa-briefcase"></i>
                                            <span>Comptabilité gérée par le cabinet <strong>{{ $cabinet->nom }}</strong>.</span>
                                        </div>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('compagny_information.update', $company->id) }}" enctype="multipart/form-data" class="cpt-carte">
                                    @csrf
                                    @method('PUT')
                                    <div class="cpt-carte-tete">
                                        <div class="ico"><i class="fa-solid fa-building"></i></div>
                                        <div>
                                            <h2>Fiche entreprise</h2>
                                            <p>Identité et coordonnées reprises sur les états et documents.</p>
                                        </div>
                                    </div>

                                    <div class="cpt-sous-titre">Identité</div>
                                    <div class="cpt-champs">
                                        <div class="large">
                                            <label for="prm-nom">Raison sociale *</label>
                                            <input type="text" id="prm-nom" name="company_name" value="{{ old('company_name', $company->company_name) }}" required maxlength="255">
                                        </div>
                                        <div>
                                            <label for="prm-forme">Forme juridique</label>
                                            <select id="prm-forme" name="juridique_form" class="no-search">
                                                <option value="">— Choisir —</option>
                                                @foreach(['SARL','SA','SAS','SASU','SNC','EI','EIRL','GIE','Association','Autre'] as $f)
                                                    <option value="{{ $f }}" @selected(old('juridique_form', $company->juridique_form) === $f)>{{ $f }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="prm-activite">Activité</label>
                                            <input type="text" id="prm-activite" name="activity" value="{{ old('activity', $company->activity) }}" placeholder="ex : Commerce de détail" maxlength="255">
                                        </div>
                                        <div>
                                            <label for="prm-capital">Capital social (FCFA)</label>
                                            <input type="number" id="prm-capital" name="social_capital" min="0" step="1" value="{{ old('social_capital', $company->social_capital) }}">
                                        </div>
                                        <div>
                                            <label for="prm-tel">Téléphone</label>
                                            <input type="text" id="prm-tel" name="phone_number" value="{{ old('phone_number', $company->phone_number) }}" maxlength="50">
                                        </div>
                                        <div class="large">
                                            <label for="prm-mail">Adresse e-mail</label>
                                            <input type="email" id="prm-mail" value="{{ $company->email_adresse }}" readonly>
                                            <div class="aide">Fixée à la création du dossier.</div>
                                        </div>
                                    </div>

                                    <div class="cpt-sous-titre">Localisation</div>
                                    <div class="cpt-champs">
                                        <div class="large">
                                            <label for="prm-adresse">Adresse</label>
                                            <input type="text" id="prm-adresse" name="adresse" value="{{ old('adresse', $company->adresse) }}" maxlength="255">
                                        </div>
                                        <div>
                                            <label for="prm-siege">Siège social</label>
                                            <input type="text" id="prm-siege" name="siege_social" value="{{ old('siege_social', $company->siege_social) }}" maxlength="255">
                                        </div>
                                        <div>
                                            <label for="prm-commune">Commune</label>
                                            <input type="text" id="prm-commune" name="commune" value="{{ old('commune', $company->commune) }}" maxlength="120">
                                        </div>
                                        <div>
                                            <label for="prm-quartier">Quartier</label>
                                            <input type="text" id="prm-quartier" name="quartier" value="{{ old('quartier', $company->quartier) }}" maxlength="120">
                                        </div>
                                        <div>
                                            <label for="prm-ville">Ville</label>
                                            <input type="text" id="prm-ville" name="city" value="{{ old('city', $company->city) }}" maxlength="50">
                                        </div>
                                        <div>
                                            <label for="prm-bp">Boîte postale</label>
                                            <input type="text" id="prm-bp" name="code_postal" value="{{ old('code_postal', $company->code_postal) }}" maxlength="20">
                                        </div>
                                        <div>
                                            <label for="prm-pays">Pays</label>
                                            <input type="text" id="prm-pays" name="country" value="{{ old('country', $company->country) }}" maxlength="100">
                                        </div>
                                    </div>

                                    <div class="cpt-sous-titre">Logo</div>
                                    <div class="prm-fichier">
                                        <input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp" aria-label="Nouveau logo">
                                        <span class="aide">JPG, PNG, SVG ou WEBP — 2 Mo au plus. Laisser vide pour garder le logo actuel.</span>
                                    </div>

                                    <div class="cpt-actions">
                                        @if(session('is_super_admin_bypassing'))
                                            <button type="button" class="cpt-btn secondaire" disabled>Modification désactivée en consultation</button>
                                        @else
                                            <button type="submit" class="cpt-btn primaire"><i class="fa-solid fa-floppy-disk"></i> Enregistrer la fiche</button>
                                        @endif
                                    </div>
                                </form>
                            </section>

                            {{-- ───────── IDENTIFICATION FISCALE ───────── --}}
                            <section class="prm-onglet {{ $onglet === 'fiscal' ? 'on' : '' }}" id="onglet-fiscal">
                                <div class="cpt-carte">
                                    <div class="cpt-carte-tete">
                                        <div class="ico"><i class="fa-solid fa-file-invoice"></i></div>
                                        <div>
                                            <h2>Identification fiscale</h2>
                                            <p>Informations DGI reprises sur la liasse fiscale.</p>
                                        </div>
                                    </div>
                                    @includeIf('parametres.partials.identification_fiscale', ['company' => $company])
                                    @unless(view()->exists('parametres.partials.identification_fiscale'))
                                        <div class="cpt-vide"><i class="fa-solid fa-file-invoice"></i>Cette section sera disponible prochainement.</div>
                                    @endunless
                                </div>
                            </section>

                            {{-- ───────── LIAISON ───────── --}}
                            <section class="prm-onglet {{ $onglet === 'liaison' ? 'on' : '' }}" id="onglet-liaison">
                                <div class="cpt-carte">
                                    <div class="cpt-carte-tete">
                                        <div class="ico"><i class="fa-solid fa-link"></i></div>
                                        <div>
                                            <h2>Liaison avec les outils externes</h2>
                                            <p>Les outils liés déversent automatiquement leurs écritures dans cette comptabilité.</p>
                                        </div>
                                    </div>

                                    @forelse($liaisons as $l)
                                        <div class="prm-liaison">
                                            <div class="prm-liaison-tete">
                                                <div>
                                                    <h3><i class="fa-solid fa-plug" style="color:#2563eb"></i> {{ $l['nom'] }}</h3>
                                                    <p>{{ $l['description'] }}</p>
                                                </div>
                                                @if($l['statut'] === 'active')
                                                    <span class="cpt-badge vert"><i class="fa-solid fa-circle-check"></i> Liaison active</span>
                                                @elseif($l['statut'] === 'coupee')
                                                    <span class="cpt-badge rouge"><i class="fa-solid fa-plug-circle-xmark"></i> Liaison coupée</span>
                                                @else
                                                    <span class="cpt-badge gris"><i class="fa-solid fa-plug"></i> Non liée</span>
                                                @endif
                                            </div>
                                            <div class="cpt-lignes">
                                                <div class="cpt-ligne"><span>Liée</span><span>{{ $l['liee'] ? 'Oui' : 'Non' }}</span></div>
                                                <div class="cpt-ligne"><span>Statut</span><span>
                                                    @if($l['statut'] === 'active') Active{{ $l['depuis'] ? ' depuis le ' . $l['depuis']->format('d/m/Y') : '' }}
                                                    @elseif($l['statut'] === 'coupee') Coupée le {{ $l['coupee_le']->format('d/m/Y') }} — les écritures déjà reçues sont conservées
                                                    @else Aucune liaison établie @endif
                                                </span></div>
                                                <div class="cpt-ligne"><span>Entreprise liée</span><span>{{ $l['reference'] ?? '—' }}</span></div>
                                                <div class="cpt-ligne"><span>Clé de liaison</span><span>
                                                    {{ $l['cle'] }}@if($l['empreinte']) <span class="cpt-badge bleu ms-2" title="Empreinte : sert à reconnaître la clé sans la révéler">empreinte {{ $l['empreinte'] }}</span>@endif
                                                </span></div>
                                                <div class="cpt-ligne"><span>Dernière synchronisation</span><span>{{ $l['derniere_reception'] ? $l['derniere_reception']->format('d/m/Y à H:i') : 'Aucune réception à ce jour' }}</span></div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="cpt-vide"><i class="fa-solid fa-link-slash"></i>Aucun outil externe n'est prévu pour ce serveur.</div>
                                    @endforelse

                                    <div class="cpt-mention">
                                        <i class="fa-solid fa-shield-halved"></i>
                                        <span>La liaison se demande depuis l'outil externe : la clé est échangée entre les deux applications et n'est jamais affichée.
                                        Adresse de cette comptabilité : <code>{{ url('/') }}</code></span>
                                    </div>
                                </div>
                            </section>
                            @endif

                            {{-- ───────── MON COMPTE ───────── --}}
                            <section class="prm-onglet {{ $onglet === 'compte' ? 'on' : '' }}" id="onglet-compte">
                                <div class="cpt-carte">
                                    <div class="cpt-carte-tete">
                                        <div class="ico"><i class="fa-solid fa-user"></i></div>
                                        <div>
                                            <h2>Mon compte</h2>
                                            <p>Vos informations personnelles, votre mot de passe et vos sessions se gèrent depuis votre profil.</p>
                                        </div>
                                    </div>
                                    <div class="cpt-lignes">
                                        <div class="cpt-ligne"><span>Nom</span><span>{{ trim($user->name . ' ' . $user->last_name) }}</span></div>
                                        <div class="cpt-ligne"><span>Adresse e-mail</span><span>{{ $user->email_adresse }}</span></div>
                                        @if($company)
                                            <div class="cpt-ligne"><span>Entreprise ouverte</span><span>{{ $company->company_name }}</span></div>
                                        @endif
                                        @if($cabinet)
                                            <div class="cpt-ligne"><span>Tenue de la comptabilité</span><span>Cabinet {{ $cabinet->nom }}</span></div>
                                        @endif
                                    </div>
                                    <div class="cpt-actions">
                                        <a href="{{ route('user.profile') }}" class="cpt-btn primaire"><i class="fa-solid fa-user-pen"></i> Ouvrir mon profil</a>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

<script>
(function () {
    // Changer de section sans recharger ; l'adresse suit, pour qu'un enregistrement
    // ou un rechargement ramène sur la même section.
    document.querySelectorAll('.cpt-nav a[data-onglet]').forEach(function (lien) {
        lien.addEventListener('click', function (e) {
            const cible = document.getElementById('onglet-' + lien.dataset.onglet);
            if (!cible) return;
            e.preventDefault();
            document.querySelectorAll('.prm-onglet').forEach(s => s.classList.remove('on'));
            document.querySelectorAll('.cpt-nav a[data-onglet]').forEach(a => a.classList.remove('on'));
            cible.classList.add('on');
            lien.classList.add('on');
            history.replaceState(null, '', lien.href);
        });
    });
})();
</script>
</body>
</html>
