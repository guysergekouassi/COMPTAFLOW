{{--
    Sélecteur d'habilitations groupé par rubrique du menu.
    Lu depuis config('accounting_permissions') : ajouter une page au catalogue
    suffit à la faire apparaître ici.

    Variables : $id (identifiant unique), $sections, $pages, $cochees (clés), $limite (null = tout accordable)
--}}
@php
    $cochees = $cochees ?? [];
    $limite = $limite ?? null;
@endphp
<div class="eq-grille" id="{{ $id }}">
    <div class="eq-grille-outils">
        <div class="eq-recherche">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="eq-grille-filtre" placeholder="Rechercher une page ou un droit…" autocomplete="off" aria-label="Rechercher une habilitation">
        </div>
        <span class="eq-grille-compteur"><b class="eq-n">0</b> / {{ collect($sections)->flatten()->count() }} cochées</span>
        <button type="button" class="eq-btn eq-btn-clair eq-grille-tout">Tout cocher</button>
        <button type="button" class="eq-btn eq-btn-clair eq-grille-rien">Tout décocher</button>
    </div>

    <div class="eq-groupes">
        @foreach($sections as $section => $perms)
            <section class="eq-groupe" data-groupe>
                <header>
                    <h4>{{ $section }}</h4>
                    <label class="eq-groupe-tout">
                        <input type="checkbox" class="eq-groupe-case"> <span>Tout cocher</span>
                    </label>
                </header>
                @foreach($perms as $cle => $libelle)
                    @php
                        $ouvre = collect($pages[$cle] ?? [])->values()->implode(' · ');
                        $bloquee = $limite !== null && !in_array($cle, $limite, true);
                    @endphp
                    <label class="eq-droit {{ $bloquee ? 'eq-bloquee' : '' }}" data-texte="{{ mb_strtolower($section . ' ' . $libelle . ' ' . $ouvre . ' ' . $cle) }}"
                           @if($bloquee) title="Vous ne possédez pas cette habilitation : vous ne pouvez pas l'accorder." @endif>
                        <span class="eq-droit-texte">
                            <span class="eq-droit-nom">{{ $libelle }}</span>
                            @if($ouvre && $ouvre !== $libelle)<span class="eq-droit-ouvre">{{ $ouvre }}</span>@endif
                        </span>
                        <span class="eq-interrupteur">
                            <input type="checkbox" name="habilitations[]" value="{{ $cle }}" class="eq-case"
                                   {{ in_array($cle, $cochees, true) ? 'checked' : '' }} {{ $bloquee ? 'disabled' : '' }}>
                            <span></span>
                        </span>
                    </label>
                @endforeach
            </section>
        @endforeach
    </div>
    <p class="eq-grille-vide" hidden>Aucune habilitation ne correspond à cette recherche.</p>
</div>
