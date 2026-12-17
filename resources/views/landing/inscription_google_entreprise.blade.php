@include('landing.partials.inscription_google_tete', ['titre' => 'Votre entreprise'])
<div class="ig-carte">
    <div class="ig-bande"></div>
    <div class="ig-corps">
        <div class="ig-etape">Étape 1 sur 2</div>
        <h1>Votre entreprise</h1>
        <p class="ig-intro">Indiquez le nom de votre entreprise ou de votre cabinet. Vous choisirez ensuite votre pack.</p>

        <div class="ig-google">
            @if(!empty($google['avatar']))<img src="{{ $google['avatar'] }}" alt="">@else<i class="fa-brands fa-google" style="font-size:22px;color:#1554c8"></i>@endif
            <div>Compte Google<br><strong>{{ $google['email'] }}</strong></div>
        </div>

        <form method="POST" action="{{ route('inscription.google.entreprise.enregistrer') }}">
            @csrf
            <div class="ig-champ">
                <label for="entreprise">Nom de l'entreprise ou du cabinet *</label>
                <input id="entreprise" name="entreprise" type="text" required maxlength="191" autofocus
                       value="{{ old('entreprise', $google['entreprise'] ?? '') }}" placeholder="Ex. : SOCIÉTÉ IVOIRE DISTRIBUTION">
                @error('entreprise')<div class="ig-erreur">{{ $message }}</div>@enderror
            </div>
            <div class="ig-grille">
                <div class="ig-champ">
                    <label for="prenom">Prénom *</label>
                    <input id="prenom" name="prenom" type="text" required maxlength="255" value="{{ old('prenom', $google['prenom'] ?? '') }}">
                    @error('prenom')<div class="ig-erreur">{{ $message }}</div>@enderror
                </div>
                <div class="ig-champ">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="255" value="{{ old('nom', $google['nom'] ?? '') }}">
                </div>
            </div>
            <div class="ig-grille">
                <div class="ig-champ">
                    <label for="juridique_form">Forme juridique</label>
                    <select id="juridique_form" name="juridique_form">
                        <option value="">Choisir…</option>
                        @foreach(['SARL', 'SAS', 'SA', 'SUARL', 'Entreprise Individuelle', 'Autre'] as $forme)
                            <option value="{{ $forme }}" @selected(old('juridique_form', $google['juridique_form'] ?? '') === $forme)>{{ $forme }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ig-champ">
                    <label for="telephone">Téléphone</label>
                    <input id="telephone" name="telephone" type="tel" maxlength="50" value="{{ old('telephone', $google['telephone'] ?? '') }}">
                </div>
            </div>
            <div class="ig-champ">
                <label for="activity">Activité</label>
                <input id="activity" name="activity" type="text" maxlength="255" value="{{ old('activity', $google['activity'] ?? '') }}" placeholder="Ex. : commerce de gros">
                <div class="ig-aide">Facultatif : vous pourrez compléter ces informations plus tard.</div>
            </div>
            <button type="submit" class="ig-bouton">Continuer vers le choix du pack <i class="fa-solid fa-arrow-right"></i></button>
        </form>
        <div class="ig-pied">Ce n'est pas votre compte ? <a href="{{ route('login') }}">Revenir à la connexion</a></div>
    </div>
</div>
</body>
</html>
