<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')
@include('analytique.partials.config_style')

<style>
    .bg-slate-50\/50 { background-color: rgb(248 250 252 / 0.5); }
    .text-gradient {
        background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .glass-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
    }
    .input-field-premium {
        transition: all 0.2s ease;
        border: 2px solid #f1f5f9 !important;
        background-color: #f8fafc !important;
        border-radius: 12px !important;
        padding: 0.65rem 1rem !important;
        font-size: 0.85rem !important;
        font-weight: 500 !important;
        width: 100%;
    }
    .input-field-premium:focus {
        border-color: #1e40af !important;
        background-color: #ffffff !important;
        outline: none !important;
    }
    .input-label-premium {
        font-size: 0.7rem !important;
        font-weight: 800 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        margin-bottom: 0.35rem !important;
        display: block !important;
    }
    .glass-card { border-radius: 16px !important; box-shadow: 0 8px 22px -16px rgba(15, 23, 42, .25) !important; }
    .an-regle-form .ventilation-row { border-left: 4px solid #2563eb !important; }
    .an-regle-form #totalPercentageDisplay { font-size: 26px; }
    .an-defile { max-height: 460px; overflow: auto; }
    .an-defile thead th { position: sticky; top: 0; z-index: 1; }
    .an-ligne-axe + .an-ligne-axe { margin-top: 5px; }
    .an-muet-fonce { color: #475569; font-size: 12.5px; }
    .an-kpi-detail { font-size: 13px; font-weight: 600; color: #475569; }
    #comptes-analytiques, #regle { scroll-margin-top: 90px; }
    .content-wrapper .grid > * { width: auto !important; }
    .btn-action { transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 64, 175, 0.2);
    }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => 'Règles <span class="text-gradient">Analytiques</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <div class="an-hero">
                            <div class="an-hero-ic"><i class="fa-solid fa-scale-balanced"></i></div>
                            <div class="an-hero-txt">
                                <h2>Règles de ventilation</h2>
                                <p>Associez un compte de charges ou de produits à une répartition par défaut entre sections analytiques. Lors de la saisie, la ventilation est proposée automatiquement.</p>
                            </div>
                            <div class="an-hero-actions">
                                <a href="{{ url('/analytique/sections') }}" class="an-btn-verre"><i class="fa-solid fa-shapes"></i> Sections</a>
                            </div>
                        </div>

                        <div class="an-kpis">
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#eff6ff;color:#1e40af"><i class="fa-solid fa-book"></i></div><div><div class="an-kpi-lbl">Comptes 6 et 7</div><div class="an-kpi-val">{{ count($accounts) }}</div></div></div>
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#f5f3ff;color:#6d28d9"><i class="fa-solid fa-shapes"></i></div><div><div class="an-kpi-lbl">Sections disponibles</div><div class="an-kpi-val">{{ count($sections) }}</div></div></div>
                            @php $sansRegle = count(array_filter($analytiques, fn ($c) => !$c['regle'])); @endphp
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#ecfdf5;color:#047857"><i class="fa-solid fa-chart-pie"></i></div><div><div class="an-kpi-lbl">Comptes analytiques</div><div class="an-kpi-val">{{ count($analytiques) }}@if($sansRegle)<span class="an-kpi-detail">, dont {{ $sansRegle }} sans règle</span>@endif</div></div></div>
                        </div>

                        @if($analytiques)
                        <div class="an-carte mb-6" id="comptes-analytiques">
                            <div class="an-carte-tete">
                                <div style="flex:1 1 320px">
                                    <h5>Comptes analytiques du dossier</h5>
                                    <div class="an-sous">Repérés dans vos écritures, avec les sections déjà utilisées. Choisissez un compte : ses sections se placent dans la règle, il reste à saisir les pourcentages.</div>
                                </div>
                                <input type="search" id="anChercher" class="input-field-premium" style="max-width:220px" placeholder="Compte, intitulé, section" aria-label="Chercher un compte analytique">
                                <select id="anRegle" class="input-field-premium" style="max-width:170px" aria-label="Filtrer par règle">
                                    <option value="">Tous</option><option value="non">Sans règle</option><option value="oui">Avec règle</option>
                                </select>
                            </div>
                            <div class="an-defile">
                                <table class="an-table">
                                    <thead><tr><th>Compte</th><th>Lignes ventilées</th><th>Sections utilisées (nombre de lignes)</th><th>Règle</th><th></th></tr></thead>
                                    <tbody>
                                        @foreach($analytiques as $c)
                                        <tr data-an-compte="{{ $c['id'] }}" data-regle="{{ $c['regle'] ? 'oui' : 'non' }}">
                                            <td><span class="an-code">{{ $c['numero'] }}</span><div class="mt-1">{{ $c['intitule'] }}</div></td>
                                            <td class="text-nowrap">@if($c['ventilees']){{ number_format($c['ventilees'], 0, ',', ' ') }} sur {{ number_format($c['lignes'], 0, ',', ' ') }}@else<span class="an-muet">Aucune</span>@endif</td>
                                            <td>
                                                @forelse(collect($c['sections'])->groupBy('axe') as $axe => $lot)
                                                    <div class="an-ligne-axe"><span class="an-muet-fonce">{{ $axe }} :</span> @foreach($lot as $x)<span class="an-chip">{{ $x['code'] }} <b>{{ number_format($x['lignes'], 0, ',', ' ') }}</b></span> @endforeach</div>
                                                @empty
                                                    <span class="an-muet">Aucune</span>
                                                @endforelse
                                            </td>
                                            <td>@forelse($c['regle'] as $x)<div class="text-nowrap">{{ $x['section'] }} {{ rtrim(rtrim(number_format($x['pourcentage'], 2, ',', ''), '0'), ',') }} %</div>@empty<span class="an-muet-fonce">À compléter</span>@endforelse</td>
                                            <td class="text-end"><button type="button" class="btn btn-sm {{ $c['regle'] ? 'btn-outline-primary' : 'btn-primary' }}" onclick="choisirCompte({{ $c['id'] }})" aria-label="{{ $c['regle'] ? 'Modifier' : 'Compléter' }} la règle du compte {{ $c['numero'] }}">{{ $c['regle'] ? 'Modifier' : 'Compléter' }}</button></td>
                                        </tr>
                                        @endforeach
                                        <tr id="anVide" hidden><td colspan="5" class="an-vide">Aucun compte ne correspond.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8" id="regle">
                            <!-- Formulaire de Configuration -->
                            <div class="lg:col-span-2">
                                <div class="glass-card an-regle-form p-8">
                                    <form action="{{ route('analytique.regles.store') }}" method="POST" id="rulesForm">
                                        @csrf
                                        <div class="mb-6">
                                            <label class="input-label-premium">Compte Général (Charges/Produits)</label>
                                            <select name="plan_comptable_id" id="accountSelect" class="select2-premium w-full" required onchange="loadRules(this.value)">
                                                <option value="">Sélectionnez un compte...</option>
                                                @foreach($accounts as $account)
                                                    <option value="{{ $account->id }}">
                                                        {{ $account->numero_de_compte }} - {{ \Illuminate\Support\Str::limit($account->intitule, 40) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="border-t border-slate-100 my-6"></div>

                                        <div id="ventilationsContainer">
                                            <div class="flex justify-between items-center mb-4">
                                                <label class="input-label-premium mb-0">Répartition Analytique</label>
                                                <button type="button" onclick="addVentilationRow()" class="btn btn-xs btn-outline-primary rounded-lg font-bold">
                                                    <i class="fas fa-plus me-1"></i> Ajouter une ligne
                                                </button>
                                            </div>
                                            
                                            <div id="rowsWrapper" class="space-y-3">
                                                <!-- Rows will be injected here via JS -->
                                            </div>
                                        </div>

                                        <div class="mt-6 p-4 bg-slate-50 rounded-xl flex justify-between items-center border border-slate-200">
                                            <div>
                                                <span class="text-xs font-bold text-slate-500 uppercase">Total Ventilation</span>
                                                <div id="totalPercentageDisplay" class="text-xl font-black text-slate-800">0%</div>
                                            </div>
                                            <button type="submit" class="btn btn-primary font-bold px-6 py-2.5 rounded-xl shadow-lg shadow-blue-200" id="submitBtn" disabled>
                                                <i class="fas fa-save me-2"></i> Enregistrer la Règle
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Explications / Aide -->
                            <div class="lg:col-span-1">
                                <div class="glass-card p-6 bg-gradient-to-br from-white to-blue-50/30">
                                    <h5 class="text-slate-800 font-black mb-4 flex items-center gap-2">
                                        <i class="fas fa-lightbulb text-yellow-500"></i> Fonctionnement
                                    </h5>
                                    <ul class="space-y-4">
                                        <li class="flex gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-600 font-bold text-xs">1</div>
                                            <p class="text-sm text-slate-600 font-medium leading-relaxed">
                                                Sélectionnez un compte comptable (Classe 6 ou 7) pour lequel vous souhaitez définir une règle.
                                            </p>
                                        </li>
                                        <li class="flex gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-600 font-bold text-xs">2</div>
                                            <p class="text-sm text-slate-600 font-medium leading-relaxed">
                                                Donnez un pourcentage à chaque section voulue. Une section laissée vide n'entre pas dans la règle.
                                            </p>
                                        </li>
                                        <li class="flex gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-600 font-bold text-xs">3</div>
                                            <p class="text-sm text-slate-600 font-medium leading-relaxed">
                                                Le total des pourcentages doit impérativement être égal à <strong>100%</strong> pour valider la règle.
                                            </p>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Template Row (Hidden) -->
    <template id="rowTemplate">
        <div class="ventilation-row grid grid-cols-12 gap-3 items-center group bg-white p-3 rounded-xl border border-slate-100 hover:border-blue-200 transition-colors shadow-sm">
            <div class="col-span-7">
                <select name="ventilations[INDEX][section_id]" class="input-field-premium text-sm section-select" aria-label="Section">
                    <option value="">Sélectionner une section...</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}">
                             [{{ $section->axe->libelle }}] {{ $section->code }} - {{ $section->libelle }}
                        </option>
                    @endforeach
                </select>
                <div class="usage-section an-muet-fonce mt-1" hidden></div>
            </div>
            <div class="col-span-3 relative">
                <input type="number" name="ventilations[INDEX][pourcentage]" class="input-field-premium text-right font-bold pourcentage-input" 
                       placeholder="%" aria-label="Pourcentage" min="0" max="100" step="0.01" oninput="calculateTotal()">
                <span class="absolute right-8 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold pointer-events-none">%</span>
            </div>
            <div class="col-span-2 text-right">
                <button type="button" onclick="removeRow(this)" class="btn btn-xs btn-outline-danger btn-icon rounded-lg" aria-label="Retirer cette ligne">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    </template>

    @include('components.footer')

    <script>
        let rowCount = 0;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Select2
            $('.select2-premium').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Rechercher un compte...'
            });
            
            // Add initial row if empty
            // addVentilationRow();
        });

        function addVentilationRow(data = null) {
            const template = document.getElementById('rowTemplate').innerHTML;
            const newRowHtml = template.replace(/INDEX/g, rowCount++);
            const wrapper = document.getElementById('rowsWrapper');
            
            // Create a temporary container to turn string into DOM nodes
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = newRowHtml;
            const newRow = tempDiv.firstElementChild;
            
            wrapper.appendChild(newRow);

            if (data) {
                newRow.querySelector('.section-select').value = data.section_id;
                newRow.querySelector('.pourcentage-input').value = data.pourcentage_defaut ?? '';
                if (data.usage) {
                    const usage = newRow.querySelector('.usage-section');
                    usage.textContent = data.usage;
                    usage.hidden = false;
                }
            }

            calculateTotal();
        }

        function removeRow(btn) {
            btn.closest('.ventilation-row').remove();
            calculateTotal();
        }

        function calculateTotal() {
            let total = 0;
            document.querySelectorAll('.pourcentage-input').forEach(input => {
                const val = parseFloat(input.value) || 0;
                total += val;
            });

            const display = document.getElementById('totalPercentageDisplay');
            display.textContent = total.toFixed(2) + '%';
            
            const submitBtn = document.getElementById('submitBtn');
            const diff = Math.abs(total - 100);

            if (diff < 0.01 && total > 0) {
                display.classList.remove('text-red-600', 'text-slate-800');
                display.classList.add('text-green-600');
                submitBtn.disabled = false;
            } else {
                display.classList.remove('text-green-600', 'text-slate-800');
                display.classList.add('text-red-600');
                submitBtn.disabled = true;
            }
        }

        // Ce que les écritures montrent de chaque compte : { compte: { ventilees, sections: [[id, lignes]] } }
        const USAGES = {{ \Illuminate\Support\Js::from($usages) }};
        const nombre = (n) => Number(n).toLocaleString('fr-FR');
        let demande = 0;

        function loadRules(accountId) {
            const wrapper = document.getElementById('rowsWrapper');
            const cetteDemande = ++demande; // la réponse d'un compte quitté entre-temps ne compte plus
            wrapper.innerHTML = '';
            calculateTotal();
            if (!accountId) return;
            wrapper.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-blue-500"></i> Chargement...</div>';

            fetch(`{{ url('/analytique/regles/get') }}/${accountId}`)
                .then(response => { if (!response.ok) throw Error(response.status); return response.json(); })
                .then(data => {
                    if (cetteDemande !== demande) return;
                    wrapper.innerHTML = '';
                    const usage = USAGES[accountId] || { ventilees: 0, sections: [] };
                    const texte = (id) => {
                        const u = usage.sections.find(x => x[0] === Number(id));
                        return u ? `Utilisée sur ${nombre(u[1])} des ${nombre(usage.ventilees)} lignes ventilées` : '';
                    };
                    if (data.rules.length) {
                        data.rules.forEach(r => addVentilationRow({ section_id: r.section_id, pourcentage_defaut: r.pourcentage_defaut, usage: texte(r.section_id) }));
                    } else {
                        // Les sections déjà utilisées, sans pourcentage : c'est à la personne de le donner.
                        usage.sections.forEach(([id]) => addVentilationRow({ section_id: id, usage: texte(id) }));
                        if (!wrapper.children.length) addVentilationRow();
                    }
                })
                .catch(error => {
                    if (cetteDemande !== demande) return;
                    console.error('Règle de ventilation :', error);
                    wrapper.innerHTML = '<div class="text-center py-4 text-red-600">La règle de ce compte n\'a pas pu être lue. Choisissez-le de nouveau.</div>';
                });
        }

        /** Depuis la liste des comptes analytiques : le compte et ses sections arrivent dans la règle. */
        function choisirCompte(id) {
            $('#accountSelect').val(String(id)).trigger('change');
            document.getElementById('regle').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Une section laissée sans pourcentage n'entre pas dans la règle.
        document.getElementById('rulesForm').addEventListener('submit', function (e) {
            const lignes = [...document.querySelectorAll('#rowsWrapper .ventilation-row')];
            const remplies = lignes.filter(l => parseFloat(l.querySelector('.pourcentage-input').value) > 0);
            const sansSection = remplies.find(l => !l.querySelector('.section-select').value);
            if (sansSection) {
                e.preventDefault();
                sansSection.querySelector('.section-select').focus();
                alert('Choisissez la section de chaque pourcentage.');
                return;
            }
            lignes.filter(l => !remplies.includes(l)).forEach(l => l.remove());
        });

        (function () {
            const boite = document.getElementById('comptes-analytiques');
            if (!boite) return;
            const chercher = document.getElementById('anChercher'), regle = document.getElementById('anRegle');
            const net = (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            const lignes = [...boite.querySelectorAll('[data-an-compte]')].map(l => [l, net([l.cells[0], l.cells[2]].map(c => c.textContent).join(' '))]);
            const filtrer = () => {
                const mots = net(chercher.value).split(/\s+/).filter(Boolean);
                let vues = 0;
                lignes.forEach(([l, t]) => {
                    l.hidden = !(mots.every(m => t.includes(m)) && (!regle.value || l.dataset.regle === regle.value));
                    if (!l.hidden) vues++;
                });
                document.getElementById('anVide').hidden = vues > 0;
            };
            chercher.addEventListener('input', filtrer);
            regle.addEventListener('change', filtrer);
        })();
    </script>
</body>
</html>
