@extends('auth.mot_de_passe.layout')

@section('titre', 'Nouveau mot de passe')

@section('contenu')
    <div class="mdp-icone"><i class="bx bx-lock-open-alt"></i></div>
    <h2 class="mdp-titre">Nouveau mot de passe</h2>
    <p class="mdp-sous-titre">
        Choisissez un nouveau mot de passe pour votre compte. Toutes vos sessions ouvertes seront fermées.
    </p>

    @if ($motif)
        <div class="mdp-alerte erreur" role="alert"><i class="bx bx-block"></i><div>{{ $motif }}</div></div>
    @endif
    @error('token')
        <div class="mdp-alerte erreur" role="alert">
            <i class="bx bx-error-circle"></i>
            <div>{{ $message }} <a href="{{ route('password.request') }}" style="color:inherit;font-weight:700">Nouveau lien</a></div>
        </div>
    @enderror

    <form method="POST" action="{{ route('password.update') }}" id="mdpFormulaire" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label for="email_adresse" class="form-label">Email</label>
            <input type="email" class="form-control" id="email_adresse" name="email_adresse" value="{{ $email }}" readonly autocomplete="username">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Nouveau mot de passe</label>
            <div class="input-group mdp-champ-mdp">
                <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                       autocomplete="new-password" required minlength="8" maxlength="191" placeholder="8 caractères minimum" autofocus>
                <button type="button" class="input-group-text btn" onclick="mdpBascule('password', this)" aria-label="Afficher le mot de passe"><i class="bx bx-hide"></i></button>
            </div>
            <ul class="mdp-regles" id="mdpRegles">
                <li data-regle="longueur"><i class="bx bx-circle"></i>8 caractères minimum</li>
                <li data-regle="lettre"><i class="bx bx-circle"></i>Des lettres</li>
                <li data-regle="chiffre"><i class="bx bx-circle"></i>Des chiffres</li>
            </ul>
            @error('password')
                <div class="mdp-erreur">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
            <div class="input-group mdp-champ-mdp">
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                       autocomplete="new-password" required minlength="8" maxlength="191" placeholder="Saisissez-le à nouveau">
                <button type="button" class="input-group-text btn" onclick="mdpBascule('password_confirmation', this)" aria-label="Afficher le mot de passe"><i class="bx bx-hide"></i></button>
            </div>
        </div>

        <button class="mdp-bouton" type="submit" @disabled($motif)><i class="bx bx-check-shield"></i> Enregistrer le nouveau mot de passe</button>
    </form>
@endsection

@push('scripts')
<script>
    function mdpBascule(id, bouton) {
        const champ = document.getElementById(id);
        const icone = bouton.querySelector('i');
        champ.type = champ.type === 'password' ? 'text' : 'password';
        icone.className = champ.type === 'password' ? 'bx bx-hide' : 'bx bx-show';
    }
    (function () {
        const champ = document.getElementById('password');
        const regles = {
            longueur: v => v.length >= 8,
            lettre: v => /[A-Za-z]/.test(v),
            chiffre: v => /\d/.test(v),
        };
        function maj() {
            document.querySelectorAll('#mdpRegles li').forEach(li => {
                const ok = regles[li.dataset.regle](champ.value);
                li.classList.toggle('ok', ok);
                li.querySelector('i').className = ok ? 'bx bx-check-circle' : 'bx bx-circle';
            });
        }
        champ.addEventListener('input', maj);
        maj();
    })();
</script>
@endpush
