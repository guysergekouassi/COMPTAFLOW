<div class="lf-inter">
    <div>
        @if(($p['annexe'] ?? null) === '301')
            ÉTAT ANNUEL DES SALAIRES<br>(ÉTAT 301)
            <br><span style="font-size:12px; font-weight:normal;">Déclaration des rémunérations versées aux salariés de l'entreprise</span>
        @else
            ÉTAT RÉCAPITULATIF DES RÉMUNÉRATIONS VERSÉES À DES CONTRIBUABLES N'AYANT PAS LA QUALITÉ DE SALARIÉS DE L'ENTREPRISE<br>(ÉTAT 302)
        @endif
    </div>
</div>
