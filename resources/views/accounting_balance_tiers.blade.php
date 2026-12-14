{{-- Balance des tiers : mise en page commune des états comptables. --}}
@include('etats_comptables.page', ['ec' => [
    'cle' => 'balance_tiers',
    'titre' => 'Balance des tiers',
    'titre_html' => 'Balance des <span class="text-gradient">tiers</span>',
    'intro' => 'Totaux et soldes de chaque tiers sur la période : suivi des encours clients et fournisseurs.',
    'icone' => 'bx-bar-chart-square',
    'objet' => 'tiers',
    'champ1' => 'plan_tiers_id_1',
    'champ2' => 'plan_tiers_id_2',
    'options' => $PlanTiers->map(fn ($p) => ['id' => $p->id, 'numero' => $p->numero_de_tiers, 'intitule' => $p->intitule]),
    'action' => route('accounting_balance_tiers.generateBalance'),
    'apercu' => route('accounting_balance_tiers.previewBalanceTiers'),
    'suppression' => route('accounting_balance_tiers.destroy', ['id' => '__ID__']),
    'apercu_titre' => 'Aperçu de la balance des tiers',
    'avec_affichage' => false,
    'avec_type_balance' => false,
    'exercice' => $exerciceEnCours,
    'documents' => collect($Balance)->map(fn ($b) => [
        'id' => $b->id, 'debut' => $b->date_debut, 'fin' => $b->date_fin, 'genere_le' => $b->updated_at ?? $b->created_at,
        'format' => $b->format, 'de' => $b->planTiers1->numero_de_tiers ?? null, 'a' => $b->planTiers2->numero_de_tiers ?? null,
        'url' => asset('balances_tiers/' . rawurlencode($b->balance_tiers)), 'nom' => $b->balance_tiers,
    ]),
]])
