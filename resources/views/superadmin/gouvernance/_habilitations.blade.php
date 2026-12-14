{{--
    Grille des habilitations d'une comptabilité, par rubrique du menu.
    Paramètres : $sections (EquipeDossier::sections()), $nom (nom du champ, défaut « habilitations »),
    $cochees (clés cochées, facultatif), $prefixe (identifiant unique de la grille).
--}}
@php $nom = $nom ?? 'habilitations'; $cochees = $cochees ?? []; $prefixe = $prefixe ?? 'hab'; @endphp
<div class="gvh" id="{{ $prefixe }}" data-erreur-pour="{{ $nom }}">
    <div class="gvh-outils">
        <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" data-gvh-tout="1"><i class="fa-solid fa-check-double"></i> Tout cocher</button>
        <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" data-gvh-tout="0"><i class="fa-regular fa-square"></i> Tout décocher</button>
        <span class="gvh-compte"><b>0</b> habilitation(s) cochée(s)</span>
    </div>
    <div class="gvh-grille">
        @foreach($sections as $section => $permissions)
            <fieldset class="gvh-section">
                <legend>
                    <label><input type="checkbox" class="gvh-rubrique"> {{ $section }}</label>
                </legend>
                @foreach($permissions as $cle => $libelle)
                    <label class="gvh-cle">
                        <input type="checkbox" name="{{ $nom }}[]" value="{{ $cle }}" @checked(in_array($cle, $cochees, true))>
                        <span>{{ $libelle }}</span>
                    </label>
                @endforeach
            </fieldset>
        @endforeach
    </div>
</div>
@once
@push('gv-styles')
<style>
    .gvh-outils { display:flex; gap:8px; align-items:center; margin-bottom:10px; flex-wrap:wrap; }
    .gvh-compte { margin-left:auto; font-size:12.5px; color:#64748b; }
    .gvh-compte b { color:#1e40af; }
    .gvh-grille { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:12px; }
    .gvh-section { border:1px solid #e5eaf2; border-radius:12px; padding:8px 12px 10px; margin:0; background:#fbfcfe; min-width:0; }
    .gvh-section legend { float:none; width:auto; font-size:12px; font-weight:800; color:#1e40af; text-transform:uppercase; letter-spacing:.04em; padding:0 6px; margin:0; }
    .gvh-section legend label { display:flex; align-items:center; gap:6px; cursor:pointer; margin:0; }
    .gvh-cle { display:flex; align-items:flex-start; gap:8px; font-size:13px; padding:4px 2px; cursor:pointer; margin:0; color:#334155; }
    .gvh-cle input, .gvh-section legend input { margin-top:3px; accent-color:#1e40af; }
</style>
@endpush
@push('gv-scripts')
<script>
window.GVH = (function () {
    function maj(g) {
        g.querySelectorAll('.gvh-section').forEach(s => {
            const cases = [...s.querySelectorAll('.gvh-cle input')], n = cases.filter(c => c.checked).length;
            const r = s.querySelector('.gvh-rubrique'); r.checked = n === cases.length; r.indeterminate = n > 0 && n < cases.length;
        });
        g.querySelector('.gvh-compte b').textContent = g.querySelectorAll('.gvh-cle input:checked').length;
    }
    function poser(g, cles) { g.querySelectorAll('.gvh-cle input').forEach(c => c.checked = cles.includes(c.value)); maj(g); }
    document.addEventListener('change', (e) => {
        const g = e.target.closest('.gvh'); if (!g) return;
        if (e.target.classList.contains('gvh-rubrique')) e.target.closest('.gvh-section').querySelectorAll('.gvh-cle input').forEach(c => c.checked = e.target.checked);
        maj(g);
    });
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-gvh-tout]'); if (!b) return;
        const g = b.closest('.gvh'); g.querySelectorAll('.gvh-cle input').forEach(c => c.checked = b.dataset.gvhTout === '1'); maj(g);
    });
    document.querySelectorAll('.gvh').forEach(maj);
    return { poser, maj };
})();
</script>
@endpush
@endonce
