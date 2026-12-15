@extends('auth.mot_de_passe.layout')

@section('titre', 'Lien expiré')

@section('contenu')
    <div class="mdp-icone rouge"><i class="bx bx-time-five"></i></div>
    <h2 class="mdp-titre">Lien invalide ou expiré</h2>
    <p class="mdp-sous-titre">
        Ce lien de réinitialisation n'est plus valable : il a déjà servi, il a dépassé ses 60 minutes de validité,
        ou un lien plus récent a été demandé depuis.
    </p>
    <a class="mdp-bouton" href="{{ route('password.request') }}"><i class="bx bx-refresh"></i> Demander un nouveau lien</a>
    <p class="mdp-bas"><a href="{{ route('login') }}">Retour à la connexion</a></p>
@endsection
