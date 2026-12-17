@include('landing.partials.inscription_google_tete', ['titre' => 'Inscription prise en compte'])
<div class="ig-carte">
    <div class="ig-bande"></div>
    <div class="ig-corps" style="text-align:center">
        <div style="width:64px;height:64px;margin:0 auto 16px;border-radius:18px;background:#fff4e5;color:#b45309;display:flex;align-items:center;justify-content:center;font-size:28px"><i class="fa-solid fa-hourglass-half"></i></div>
        <div class="ig-etape" style="color:#b45309">En cours de validation</div>
        <h1>Votre inscription est bien prise en compte</h1>
        <p class="ig-intro">
            Merci {{ $recue['prenom'] }}. La demande de <strong>{{ $recue['structure'] }}</strong>
            ({{ $recue['pack'] === 'cabinet' ? 'Pack Cabinet' : 'Pack Entreprise' }}) est en cours de validation par notre équipe.
            Un email de confirmation vient de vous être envoyé à <strong>{{ $recue['email'] }}</strong>,
            et vous serez prévenu par email dès que votre accès sera ouvert.
        </p>
        <a href="{{ route('landing.index') }}" class="ig-bouton">Retour à l'accueil</a>
        <div class="ig-pied">Une question ? <a href="mailto:it.dcknowing@gmail.com">it.dcknowing@gmail.com</a></div>
    </div>
</div>
</body>
</html>
