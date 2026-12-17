<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('user.partials.style_compte')

<style>
    .pfl-identite { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
    .pfl-avatar { width: 84px; height: 84px; flex: 0 0 84px; border-radius: 50%; display: grid; place-items: center; font-size: 28px; font-weight: 800; color: #fff;
                  background: linear-gradient(135deg, #2563eb, #1e3a8a); overflow: hidden; box-shadow: 0 0 0 4px #fff, 0 6px 18px -8px rgba(30,64,175,.6); }
    .pfl-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .pfl-identite h2 { font-size: 21px !important; font-weight: 800 !important; margin: 0 !important; }
    .pfl-identite .mail { color: var(--gris); font-size: 13.5px; margin-top: 2px; }
    .pfl-identite .etiquettes { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
    .pfl-photo { margin-left: auto; }
    .pfl-photo input { display: none; }
    .pfl-deux { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; align-items: start; }
    @media (max-width: 1100px) { .pfl-deux { grid-template-columns: minmax(0, 1fr); } }
    .pfl-session { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-bottom: 1px solid #eef2f7; font-size: 13.5px; }
    .pfl-session:last-child { border-bottom: 0; }
    .pfl-session .ico { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; display: grid; place-items: center; background: #f1f5f9; color: #475569; }
    .pfl-session small { color: var(--gris); display: block; font-size: 12px; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Mon profil'])

            <div class="content-wrapper">
                <div class="cpt">
                    @include('user.partials.flash_compte')
                    @if($consultation)
                        <div class="cpt-flash ko"><i class="fa-solid fa-eye mt-1"></i><div>Mode consultation : ce profil est affiché en lecture seule.</div></div>
                    @endif

                    {{-- Identité --}}
                    <div class="cpt-carte">
                        <div class="pfl-identite">
                            <div class="pfl-avatar">
                                @if($user->profile_photo_path)
                                    <img src="{{ route('user.profile.photo') }}" alt="Photo de {{ $user->name }}">
                                @else
                                    {{ $user->initiales }}
                                @endif
                            </div>
                            <div style="min-width:0">
                                <h2>{{ trim($user->name . ' ' . $user->last_name) }}</h2>
                                <div class="mail">{{ $user->email_adresse }}</div>
                                <div class="etiquettes">
                                    <span class="cpt-badge bleu"><i class="fa-solid fa-id-badge"></i> {{ $titre }}</span>
                                    @if($company)
                                        <span class="cpt-badge gris"><i class="fa-solid fa-building"></i> {{ $company->company_name }}</span>
                                    @endif
                                </div>
                            </div>
                            @unless($consultation)
                            <form class="pfl-photo" method="POST" action="{{ route('user.settings.avatar') }}" enctype="multipart/form-data">
                                @csrf
                                <label class="cpt-btn secondaire mb-0" style="font-size:13px">
                                    <i class="fa-solid fa-camera"></i> {{ $user->profile_photo_path ? 'Changer la photo' : 'Ajouter une photo' }}
                                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/gif" onchange="this.form.submit()">
                                </label>
                            </form>
                            @endunless
                        </div>
                        @if($cabinet)
                            <div class="cpt-mention mt-3"><i class="fa-solid fa-briefcase"></i>
                                <span>Comptabilité gérée par le cabinet <strong>{{ $cabinet->nom }}</strong>.</span>
                            </div>
                        @endif
                    </div>

                    <div class="pfl-deux">
                        {{-- Informations personnelles --}}
                        <form method="POST" action="{{ route('user.settings.account') }}" class="cpt-carte">
                            @csrf
                            @method('PUT')
                            <div class="cpt-carte-tete">
                                <div class="ico"><i class="fa-solid fa-user-pen"></i></div>
                                <div><h2>Informations personnelles</h2><p>Votre nom et l'adresse e-mail de connexion.</p></div>
                            </div>
                            <div class="cpt-champs">
                                <div>
                                    <label for="pfl-prenom">Prénom</label>
                                    <input type="text" id="pfl-prenom" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" @readonly($consultation)>
                                </div>
                                <div>
                                    <label for="pfl-nom">Nom</label>
                                    <input type="text" id="pfl-nom" name="last_name" value="{{ old('last_name', $user->last_name) }}" required maxlength="255" @readonly($consultation)>
                                </div>
                                <div class="large">
                                    <label for="pfl-mail">Adresse e-mail</label>
                                    <input type="email" id="pfl-mail" name="email_adresse" value="{{ old('email_adresse', $user->email_adresse) }}" required @readonly($consultation)>
                                    <div class="aide">Sert à vous connecter et à recevoir les alertes.</div>
                                </div>
                            </div>
                            <div class="cpt-lignes mt-3">
                                <div class="cpt-ligne"><span>Rôle sur ce dossier</span><span>{{ $titre }}</span></div>
                                <div class="cpt-ligne"><span>Entreprise ouverte</span><span>{{ $company->company_name ?? '—' }}</span></div>
                                <div class="cpt-ligne"><span>Compte créé le</span><span>{{ optional($user->created_at)->format('d/m/Y') ?? '—' }}</span></div>
                            </div>
                            @unless($consultation)
                            <div class="cpt-actions">
                                <button type="submit" class="cpt-btn primaire"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
                            </div>
                            @endunless
                        </form>

                        <div>
                            {{-- Mot de passe --}}
                            <form method="POST" action="{{ route('user.settings.password') }}" class="cpt-carte">
                                @csrf
                                @method('PUT')
                                <div class="cpt-carte-tete">
                                    <div class="ico"><i class="fa-solid fa-key"></i></div>
                                    <div><h2>Mot de passe</h2><p>8 caractères au moins.</p></div>
                                </div>
                                <div class="cpt-champs">
                                    <div class="large">
                                        <label for="pfl-actuel">Mot de passe actuel</label>
                                        <input type="password" id="pfl-actuel" name="current_password" autocomplete="current-password" required @disabled($consultation)>
                                    </div>
                                    <div>
                                        <label for="pfl-nouveau">Nouveau mot de passe</label>
                                        <input type="password" id="pfl-nouveau" name="password" autocomplete="new-password" minlength="8" required @disabled($consultation)>
                                    </div>
                                    <div>
                                        <label for="pfl-confirme">Confirmation</label>
                                        <input type="password" id="pfl-confirme" name="password_confirmation" autocomplete="new-password" minlength="8" required @disabled($consultation)>
                                    </div>
                                </div>
                                @unless($consultation)
                                <div class="cpt-actions">
                                    <button type="submit" class="cpt-btn primaire"><i class="fa-solid fa-lock"></i> Changer le mot de passe</button>
                                </div>
                                @endunless
                            </form>

                            {{-- Sessions --}}
                            <div class="cpt-carte">
                                <div class="cpt-carte-tete">
                                    <div class="ico"><i class="fa-solid fa-shield-halved"></i></div>
                                    <div><h2>Sessions et sécurité</h2><p>Les appareils actuellement connectés à votre compte.</p></div>
                                </div>
                                @if($sessions === null)
                                    <div class="cpt-vide"><i class="fa-solid fa-laptop"></i>Le suivi des sessions n'est pas activé sur ce serveur.<br>Pensez à vous déconnecter sur les postes partagés.</div>
                                @elseif($sessions->isEmpty())
                                    <div class="cpt-vide"><i class="fa-solid fa-laptop"></i>Aucune session enregistrée.</div>
                                @else
                                    @foreach($sessions as $s)
                                        <div class="pfl-session">
                                            <div class="ico"><i class="fa-solid {{ str_contains($s['appareil'], 'Android') || str_contains($s['appareil'], 'iOS') ? 'fa-mobile-screen' : 'fa-laptop' }}"></i></div>
                                            <div style="flex:1;min-width:0">
                                                <strong>{{ $s['appareil'] }}</strong>
                                                <small>{{ $s['ip'] }} · actif {{ $s['derniere_activite']->locale('fr')->diffForHumans() }}</small>
                                            </div>
                                            @if($s['courante'])<span class="cpt-badge vert">Cette session</span>@endif
                                        </div>
                                    @endforeach
                                    @if(!$consultation && $sessions->where('courante', false)->isNotEmpty())
                                        <form method="POST" action="{{ route('user.profile.sessions.fermer') }}" class="cpt-actions" onsubmit="return confirm('Fermer toutes les autres sessions ouvertes sur ce compte ?');">
                                            @csrf
                                            <button type="submit" class="cpt-btn danger"><i class="fa-solid fa-right-from-bracket"></i> Fermer les autres sessions</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>
</body>
</html>
