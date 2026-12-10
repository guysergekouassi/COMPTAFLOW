{{-- Guide d'importation : colonnes attendues pour chaque fichier. Préfixe gi-. --}}
<style>
    #modalImportInstructions .modal-dialog { max-width: 1080px !important; width: calc(100% - 32px) !important; }
    #modalImportInstructions .modal-content { width: 100% !important; max-width: 100% !important; }
    #modalImportInstructions .modal-content { border: 0; border-radius: 18px; overflow: hidden; }
    #modalImportInstructions .gi-tete { background: linear-gradient(120deg, #1e3a8a, #2563eb); color: #fff; padding: 20px 26px; display: flex; align-items: center; gap: 14px; }
    #modalImportInstructions .gi-tete h5 { color: #fff; font-weight: 800; margin: 0; font-size: 18px; }
    #modalImportInstructions .gi-tete p { margin: 0; color: #dbeafe; font-size: 13px; }
    #modalImportInstructions .gi-corps { display: grid; grid-template-columns: 220px minmax(0, 1fr); min-height: 460px; }
    @media (max-width: 768px) { #modalImportInstructions .gi-corps { grid-template-columns: minmax(0, 1fr); } }
    #modalImportInstructions .gi-nav { background: #f5f7fb; border-right: 1px solid #e2e8f0; padding: 14px 10px; display: flex; flex-direction: column; gap: 4px; }
    #modalImportInstructions .gi-nav .nav-link { text-align: left; border: 0; border-radius: 10px; padding: 10px 12px; font-weight: 700; font-size: 13px; color: #475569; background: transparent; display: flex; gap: 10px; align-items: center; width: 100%; }
    #modalImportInstructions .gi-nav .nav-link i { width: 18px; text-align: center; }
    #modalImportInstructions .gi-nav .nav-link.active { background: #fff; color: #1e40af; box-shadow: 0 2px 8px -3px rgba(15, 23, 42, .2); }
    #modalImportInstructions .gi-pan { padding: 22px 26px; font-size: 13.5px; color: #334155; }
    #modalImportInstructions .gi-pan h6 { font-weight: 800; color: #0f172a; font-size: 15px; margin-bottom: 6px; }
    #modalImportInstructions .gi-t { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; font-size: 12.5px; margin: 10px 0 14px; }
    #modalImportInstructions .gi-t th { background: #eff6ff; color: #1e3a8a; font-weight: 800; padding: 8px 10px; text-align: left; }
    #modalImportInstructions .gi-t td { padding: 7px 10px; border-top: 1px solid #eef2f7; vertical-align: top; }
    #modalImportInstructions .gi-t td:first-child { font-weight: 700; white-space: nowrap; color: #0f172a; }
    #modalImportInstructions .gi-ex { font-family: ui-monospace, Menlo, monospace; font-size: 12px; background: #0f172a; color: #e2e8f0; border-radius: 10px; padding: 10px 12px; white-space: pre; overflow-x: auto; margin-bottom: 12px; }
    #modalImportInstructions .gi-req { display: inline-block; font-size: 10.5px; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: #dbeafe; color: #1e40af; margin-left: 4px; }
    #modalImportInstructions .gi-opt { display: inline-block; font-size: 10.5px; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: #f1f5f9; color: #64748b; margin-left: 4px; }
    #modalImportInstructions .gi-auto { display: inline-block; font-size: 10.5px; font-weight: 800; padding: 1px 7px; border-radius: 999px; background: #ecfdf5; color: #047857; margin-left: 4px; }
    #modalImportInstructions .gi-note { border-radius: 12px; padding: 10px 14px; font-size: 13px; margin-top: 8px; }
    #modalImportInstructions .gi-note.bleu { background: #eff6ff; color: #1e3a8a; }
    #modalImportInstructions .gi-note.ambre { background: #fffbeb; color: #78350f; }
</style>

<div class="modal fade" id="modalImportInstructions" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="gi-tete">
                <i class="fa-solid fa-book-open-reader fa-2x"></i>
                <div class="flex-grow-1"><h5>Guide d'importation</h5><p>Les colonnes attendues pour chaque fichier. Les noms de colonnes sont reconnus sans tenir compte des majuscules ni des accents.</p></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="gi-corps">
                <div class="nav gi-nav" role="tablist">
                    <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#gi-formats"><i class="fa-solid fa-file-lines"></i> Formats de fichier</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#gi-plan"><i class="fa-solid fa-book-bookmark"></i> Modèle de plan</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#gi-tiers"><i class="fa-solid fa-users"></i> Modèle de tiers</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#gi-journaux"><i class="fa-solid fa-book-open"></i> Structure journaux</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#gi-analytique"><i class="fa-solid fa-chart-pie"></i> Plan analytique</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#gi-ecritures"><i class="fa-solid fa-right-left"></i> Écritures</button>
                </div>
                <div class="tab-content p-0 border-0 shadow-none bg-transparent">
                    <div class="tab-pane fade show active gi-pan" id="gi-formats">
                        <h6>Quatre formats, choisis dans la liste « Format »</h6>
                        <table class="gi-t">
                            <tr><th>Format</th><th>Extensions</th><th>Ce qui est lu</th></tr>
                            <tr><td>Texte (.txt)</td><td>.txt, .csv, .prn</td><td>Export texte d'un logiciel comptable : séparateur tabulation, point-virgule, barre « | » ou virgule détecté seul ; à défaut, colonnes à largeur fixe. Encodage ANSI ou UTF-8.</td></tr>
                            <tr><td>Excel/CSV</td><td>.xlsx, .xls, .xlsm, .ods, .csv</td><td>Première feuille du classeur. Les dates Excel sont comprises.</td></tr>
                            <tr><td>XML</td><td>.xml</td><td>Le bloc répété (ex. &lt;Ecriture&gt;) : chaque balise enfant devient une colonne.</td></tr>
                            <tr><td>HTML</td><td>.html, .htm</td><td>Le plus grand tableau de la page (&lt;table&gt;) ; la ligne &lt;th&gt; sert d'en-tête.</td></tr>
                        </table>
                        <div class="gi-note bleu"><i class="fa-solid fa-circle-info me-1"></i> Le fichier doit correspondre au format choisi, sinon il est refusé avec un message. Après le chargement : <strong>associer les colonnes</strong> (proposé d'office) → <strong>aperçu</strong> avec les erreurs regroupées et corrigeables → <strong>valider</strong>.</div>
                        <div class="gi-note ambre"><i class="fa-solid fa-triangle-exclamation me-1"></i> Avant le premier import, réglez dans la configuration le nombre de caractères des comptes, tiers et codes journaux : les numéros importés sont mis à ce format, l'original est gardé en trace.</div>
                    </div>

                    <div class="tab-pane fade gi-pan" id="gi-plan">
                        <h6>Plan comptable</h6>
                        <table class="gi-t">
                            <tr><th>Colonne</th><th>Contenu</th></tr>
                            <tr><td>Numéro de compte <span class="gi-req">obligatoire</span></td><td>601000, 4011… Remis à la longueur de la configuration (601 → 601000) ; l'original est conservé.</td></tr>
                            <tr><td>Intitulé <span class="gi-req">obligatoire</span></td><td>Achats de marchandises</td></tr>
                            <tr><td>Saisie analytique <span class="gi-opt">facultatif</span></td><td>Oui / Non : la ventilation analytique est proposée d'office à la saisie sur ce compte.</td></tr>
                            <tr><td>N° plan analytique, Abrégé <span class="gi-opt">facultatif</span></td><td>Export « comptes généraux et analytiques » : une ligne qui porte un N° plan est une section de cet axe.</td></tr>
                        </table>
                        <div class="gi-ex">Numéro de compte;Intitulé du compte;Saisie analytique
601000;ACHATS DE MARCHANDISES;Oui
701000;VENTES DE MARCHANDISES;Non</div>
                    </div>

                    <div class="tab-pane fade gi-pan" id="gi-tiers">
                        <h6>Plan tiers</h6>
                        <table class="gi-t">
                            <tr><th>Colonne</th><th>Contenu</th></tr>
                            <tr><td>Intitulé <span class="gi-req">obligatoire</span></td><td>ETS KOUASSI &amp; FILS</td></tr>
                            <tr><td>Compte général <span class="gi-req">obligatoire</span></td><td>Le compte collectif : 401000, 411000… Il doit exister dans le plan comptable.</td></tr>
                            <tr><td>N° tiers <span class="gi-auto">généré</span></td><td>Le numéro est recréé selon la configuration (préfixe + longueur) ; votre numéro reste en référence pour retrouver le tiers dans les écritures.</td></tr>
                            <tr><td>Type <span class="gi-auto">déduit</span></td><td>Client, Fournisseur, Personnel… déduit du compte général (411 → client, 401 → fournisseur) s'il est absent.</td></tr>
                        </table>
                        <div class="gi-ex">N° tiers;Intitulé;Type;Compte général
FKOUAS;ETS KOUASSI &amp; FILS;Fournisseur;401000
CPLAT;BOUTIQUE DU PLATEAU;Client;411000</div>
                    </div>

                    <div class="tab-pane fade gi-pan" id="gi-journaux">
                        <h6>Codes journaux</h6>
                        <table class="gi-t">
                            <tr><th>Colonne</th><th>Contenu</th></tr>
                            <tr><td>Code journal <span class="gi-req">obligatoire</span></td><td>ACH, VTE, BQ1… Mis à la longueur de la configuration ; l'original est conservé.</td></tr>
                            <tr><td>Intitulé <span class="gi-req">obligatoire</span></td><td>JOURNAL DES ACHATS</td></tr>
                            <tr><td>Type <span class="gi-req">obligatoire</span></td><td>Achats, Ventes, Banque, Caisse, Opérations Diverses… (déduit du code s'il manque).</td></tr>
                            <tr><td>Compte de trésorerie <span class="gi-opt">banque / caisse</span></td><td>521100, 571000 : requis pour un journal de banque ou de caisse.</td></tr>
                            <tr><td>Analytique, Rapprochement <span class="gi-opt">facultatif</span></td><td>Oui / Non.</td></tr>
                        </table>
                        <div class="gi-ex">Code journal;Intitulé;Type;Compte de trésorerie
ACH;JOURNAL DES ACHATS;Achats;
BQ1;SOCIETE GENERALE CI;Banque;521100</div>
                    </div>

                    <div class="tab-pane fade gi-pan" id="gi-analytique">
                        <h6>Plan analytique (axes et sections)</h6>
                        <p class="mb-1">Quatre colonnes dans cet ordre, Excel, CSV ou texte (format Sage « Comptes généraux/analytiques », largeur fixe acceptée). Import direct depuis la carte <strong>Plan analytique</strong>.</p>
                        <table class="gi-t">
                            <tr><th>Colonne</th><th>Contenu</th></tr>
                            <tr><td>A · N° plan analytique</td><td>Code de l'axe (1, 2, AX1…). Vide : l'axe choisi à l'écran. Un axe absent est créé.</td></tr>
                            <tr><td>B · Abrégé</td><td>Nom court de la section.</td></tr>
                            <tr><td>C · Intitulé</td><td>Libellé de la section.</td></tr>
                            <tr><td>D · N° compte analytique</td><td>Code de la section (lettres ou chiffres). Une section existante (même axe, même numéro) est mise à jour ; rien n'est supprimé.</td></tr>
                        </table>
                        <div class="gi-ex">N° plan analytique;Abrégé;Intitulé;N° compte analytique
1;BOUTIQUE;Boutique Plateau;MAG01
1;DEPOT;Dépôt Yopougon;MAG02</div>
                    </div>

                    <div class="tab-pane fade gi-pan" id="gi-ecritures">
                        <h6>Écritures (format standard, colonnes A → K)</h6>
                        <table class="gi-t">
                            <tr><th>Colonne</th><th>Contenu</th></tr>
                            <tr><td>A · Date <span class="gi-req">obligatoire</span></td><td>020126, 02012026, 02/01/2026, 2026-01-02 ou date Excel.</td></tr>
                            <tr><td>B · N° pièce / saisie <span class="gi-opt">conseillé</span></td><td>Regroupe les lignes d'une même pièce ; le N° de saisie ComptaFlow est généré, le vôtre est gardé.</td></tr>
                            <tr><td>C · Journal <span class="gi-req">obligatoire</span></td><td>Code du journal (doit exister ou être créé dans l'aperçu).</td></tr>
                            <tr><td>D · Référence <span class="gi-opt">facultatif</span></td><td>N° de facture, de chèque…</td></tr>
                            <tr><td>E · Compte <span class="gi-req">obligatoire</span></td><td>Compte général (collectif 401000 / 411000 pour une ligne de tiers).</td></tr>
                            <tr><td>F · Libellé <span class="gi-req">obligatoire</span></td><td>Texte de l'opération.</td></tr>
                            <tr><td>G · Débit / H · Crédit <span class="gi-req">obligatoire</span></td><td>Montants (1500, 1 500, 1500,50). La pièce doit être équilibrée.</td></tr>
                            <tr><td>I · Tiers <span class="gi-opt">facultatif</span></td><td>N° du tiers (votre numéro d'origine est reconnu).</td></tr>
                            <tr><td>J · N° plan analytique <span class="gi-opt">analytique</span></td><td>0 ou vide = ligne générale ; 1, 2… = ligne analytique de cet axe.</td></tr>
                            <tr><td>K · N° section <span class="gi-opt">analytique</span></td><td>Code de la section. Un « N° section » par plan possible (K, L, M…) : associez la première.</td></tr>
                        </table>
                        <div class="gi-ex">020126  110  ACH  FN01  601000  Achat marchandises  185609  0                0
020126  110  ACH  FN01  601000  Achat marchandises  185609  0                1  MAG01
020126  110  ACH  FN01  401000  Achat marchandises  0       185609  F0012    0</div>
                        <div class="gi-note ambre"><i class="fa-solid fa-chart-pie me-1"></i> La 2e ligne (plan 1, section MAG01) n'est pas une écriture de plus : elle ventile la ligne générale qui la précède pour son montant. Plusieurs lignes analytiques peuvent partager une même charge (60 % / 40 %).</div>
                        <div class="gi-note bleu"><i class="fa-solid fa-rotate me-1"></i> Le fichier « Texte (.txt) » produit par Exportation de données suit exactement ce format : il se réimporte tel quel.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-primary fw-bold px-4 rounded-3" data-bs-dismiss="modal">J'ai compris</button>
            </div>
        </div>
    </div>
</div>
