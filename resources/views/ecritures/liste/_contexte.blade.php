{{-- Groupes posés depuis un hub (type de journal, catégorie de tiers) : ils
     n'ont pas de liste dans la barre, on les montre ici et on les retire d'un clic. --}}
@if(!empty($data['journal_type']))
    <button type="button" class="el-ctx" data-retirer="journal_type" title="Retirer ce filtre">
        <i class="bx bx-layer"></i> Journaux : {{ $data['journal_type'] }} <i class="bx bx-x"></i>
    </button>
@endif
@if(!empty($data['tiers_categorie']))
    <button type="button" class="el-ctx" data-retirer="tiers_categorie" title="Retirer ce filtre">
        <i class="bx bx-group"></i> Tiers : {{ ucfirst(mb_strtolower($data['tiers_categorie'])) }} <i class="bx bx-x"></i>
    </button>
@endif
