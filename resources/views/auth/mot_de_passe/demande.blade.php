@extends('auth.mot_de_passe.layout')

@section('titre', 'Mot de passe oublié')

@section('contenu')
    <div class="mdp-icone"><i class="bx bx-key"></i></div>
    <h2 class="mdp-titre">Mot de passe oublié ?</h2>
    <p class="mdp-sous-titre">
        Indiquez l'adresse email de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.
    </p>

    @if (session('status'))
        <div class="mdp-alerte succes" role="status">
            <i class="bx bx-envelope"></i>
            <div>{{ session('status') }}<br><small>Le lien est valable 60 minutes et ne sert qu'une fois.</small></div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email_adresse" class="form-label">Email</label>
            <input type="email" class="form-control @error('email_adresse') is-invalid @enderror" id="email_adresse" name="email_adresse"
                   placeholder="vous@entreprise.com" autocomplete="username" autofocus required maxlength="191"
                   value="{{ old('email_adresse') }}" />
            @error('email_adresse')
                <div class="mdp-erreur">{{ $message }}</div>
            @enderror
        </div>
        <button class="mdp-bouton" type="submit"><i class="bx bx-send"></i> Envoyer le lien de réinitialisation</button>
    </form>

    <p class="mdp-bas">
        Vous vous souvenez de votre mot de passe ? <a href="{{ route('login') }}">Se connecter</a>
    </p>
    <p class="mdp-bas" style="margin-top:.6rem;font-size:.78rem;color:#71819a">
        Connexion avec le code entreprise ou avec Google : aucun mot de passe n'est nécessaire.
    </p>
@endsection
