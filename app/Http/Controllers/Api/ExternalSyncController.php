<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\AdminConfigController;
use App\Jobs\ImportCommitJob;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ImportStaging;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\User;
use App\Services\UniformisationImport;
use App\Services\NumerotationSaisie;
use App\Support\SourceDeversement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


/**
 * ExternalSyncController
 * Points d'entrée de la liaison Selflow ↔ COMPTAFLOW.
 *
 * Le secret partagé `EXTERNAL_SYNC_SECRET` dit que l'appel vient de Selflow ; il
 * ne dit **pas quelle entreprise appelle**. Les deux déversements sont donc
 * désormais filtrés par `cle.entreprise`, qui résout le dossier depuis l'en-tête
 * `X-Company-Key` et refuse une clé désignant un autre dossier que celui annoncé
 * dans le corps. Le cycle de vie de cette clé — provision, revoke, verify — vit
 * dans `ExternalCompanyController`.
 */
class ExternalSyncController extends Controller
{

    /**
     * Les deux exercices se recouvrent-ils ?
     *
     * Selflow annonce l'exercice qu'il a ouvert ; on prenait le nôtre sans
     * jamais comparer. Une pièce d'un exercice que Selflow vient de clore se
     * serait rangée dans l'exercice courant de Comptaflow, et les deux balances
     * auraient divergé sans qu'aucun écran ne le dise.
     *
     * On tolère un décalage de bornes — les deux applications n'ont pas
     * forcément le même premier jour — mais pas deux exercices disjoints.
     *
     * @return string|null le motif du refus, ou `null` si tout va bien
     */
    private static function desaccordDExercice($exercice, ?string $debut, ?string $fin): ?string
    {
        // Selflow ne dit rien : on ne peut rien vérifier, et refuser sur ce
        // seul motif bloquerait les versions antérieures du connecteur.
        if (empty($debut) || empty($fin)) {
            return null;
        }

        $notre = [$exercice->date_debut, $exercice->date_fin];

        if (empty($notre[0]) || empty($notre[1])) {
            return null;
        }

        $nDebut = \Carbon\Carbon::parse($notre[0]);
        $nFin   = \Carbon\Carbon::parse($notre[1]);
        $sDebut = \Carbon\Carbon::parse($debut);
        $sFin   = \Carbon\Carbon::parse($fin);

        if ($sFin->lt($nDebut) || $sDebut->gt($nFin)) {
            return sprintf(
                'Les exercices ne se recouvrent pas : la source travaille du %s au %s, '
                . 'l\'exercice COMPTAFLOW de cette date va du %s au %s. Alignez les exercices avant de déverser.',
                $sDebut->format('d/m/Y'), $sFin->format('d/m/Y'),
                $nDebut->format('d/m/Y'), $nFin->format('d/m/Y')
            );
        }

        return null;
    }

    /**
     * Le compte général, créé s'il manque — avec le bon type.
     *
     * `type_de_compte` valait **`actif`** en dur, pour tous les comptes créés
     * à la volée : un compte de vente `701000` arrivait donc au bilan, du côté
     * de l'actif. Les états de Comptaflow devenaient faux, et l'erreur ne se
     * voyait qu'au compte de résultat, vide.
     *
     * La classe du compte SYSCOHADA dit son type, et elle le dit sans
     * ambiguïté — c'est le premier chiffre du numéro.
     */
    private static function compteGeneral($company, string $numero, string $libelle, ?string $strategie = null)
    {
        $brut     = trim($numero);
        $uniforme = UniformisationImport::numeroDeCompte($brut, UniformisationImport::chiffresDeCompte($company));

        // Un numéro sans un seul chiffre n'est pas uniformisable ; on le range
        // tel quel plutôt que de perdre la ligne.
        if ($uniforme === '') {
            $uniforme = strtoupper($brut);
        }

        $existant = UniformisationImport::compte($company, $brut);

        // Le plan de Comptaflow fait foi : un compte déjà là n'est jamais
        // réécrit, ni son intitulé ni son type. C'est sa configuration
        // d'origine, et Selflow n'a pas à la corriger.
        if ($existant) {
            return $existant;
        }

        return PlanComptable::create(array_filter([
            'numero_de_compte' => $uniforme,
            // Le numéro tel que Selflow le nomme, rangé **sous** le nôtre.
            // C'est lui qui retrouvera le compte quand les écritures
            // arriveront, puisqu'elles désignent les comptes à la manière de
            // Selflow et non à la nôtre.
            'numero_original'  => $brut !== $uniforme ? $brut : null,
            'intitule'         => $libelle ?: 'Compte ' . $uniforme,
            'company_id'       => $company->id,
            'user_id'          => $company->user_id,
            'type_de_compte'   => self::typeDeCompte($uniforme),
            // La classe est le premier chiffre du numéro : la renseigner ici
            // évite qu'un compte venu de Selflow reste hors de tout état.
            'classe'           => is_numeric(substr($uniforme, 0, 1)) ? substr($uniforme, 0, 1) : null,
            'adding_strategy'  => $strategie,
        ], fn ($v) => $v !== null));
    }

    /**
     * Le type d'un compte, d'après sa classe SYSCOHADA.
     *
     * | Classe | Nature | Type |
     * |---|---|---|
     * | 1 | Ressources durables | passif |
     * | 2 | Actif immobilisé | actif |
     * | 3 | Stocks | actif |
     * | 4 | Tiers | actif ou passif selon le compte — `actif` par défaut, l'utilisateur tranche |
     * | 5 | Trésorerie | actif |
     * | 6 | Charges | charge |
     * | 7 | Produits | produit |
     * | 8 | Autres charges et produits | charge |
     * | 9 | Analytique | analytique |
     */
    private static function typeDeCompte(string $numero): string
    {
        return match (substr($numero, 0, 1)) {
            '1'      => 'passif',
            '2', '3', '5' => 'actif',
            '4'      => 'actif',
            '6', '8' => 'charge',
            '7'      => 'produit',
            '9'      => 'analytique',
            default  => 'actif',
        };
    }

    /**
     * Le compte de tiers désigné par Selflow, s'il existe chez nous.
     *
     * **On ne le crée pas.** Le plan de tiers est la configuration d'origine de
     * Comptaflow : y ajouter des fiches depuis Selflow ferait deux référentiels
     * concurrents, et le comptable ne saurait plus lequel fait foi. Un tiers
     * inconnu laisse l'écriture sur son seul compte collectif — ce qui est
     * juste, quoique moins précis — et le comptable le rattachera lui-même.
     */
    private static function tiers($company, ?string $numeroTiers, $planComptableId): ?int
    {
        if (empty($numeroTiers)) {
            return null;
        }

        // Cherché d'abord sur `numero_original` : Comptaflow régénère les
        // numéros de tiers à sa convention, et le numéro que Selflow porte
        // dans ses écritures n'est plus celui rangé dans `numero_de_tiers`.
        // Sans ce détour, aucune écriture ne retrouvait son tiers et toutes
        // retombaient sur le compte collectif — le défaut même que la
        // transmission du tiers avait corrigé.
        return UniformisationImport::tiers($company, $numeroTiers)?->id;
    }

    /**
     * Le secret fourni est-il celui que l'on attend ?
     *
     * Deux corrections en une :
     *
     * - **un secret non configuré ne vaut pas « pas de contrôle ».** La valeur
     *   de repli en dur — « selflow-comptaflow-secret-2026 » — était publiée
     *   dans le dépôt : quiconque l'a lue pouvait déverser des écritures dans
     *   la comptabilité de n'importe quelle entreprise liée, ou lire la liste
     *   de toutes les entreprises de la plateforme. Sans variable
     *   d'environnement, on refuse désormais tout ;
     * - **`hash_equals` plutôt que `!==`.** Une comparaison de chaînes ordinaire
     *   s'arrête au premier caractère différent : le temps de réponse révèle
     *   alors combien de caractères sont justes, et le secret se devine
     *   caractère par caractère. `hash_equals` compare en temps constant.
     */
    private static function secretValide(?string $fourni, ?string $attendu): bool
    {
        if (empty($attendu) || empty($fourni)) {
            return false;
        }

        return hash_equals($attendu, $fourni);
    }

    /**
     * Le dossier visé par la requête — d'après la clé, pas d'après le corps.
     *
     * `entreprise_liee` est posé par le filtre `cle.entreprise` à partir de
     * l'en-tête `X-Company-Key`, et c'est la seule source digne de foi : le
     * secret partagé dit que l'appel vient de Selflow, il ne dit pas de quelle
     * entreprise. Chercher le dossier dans le corps revenait à laisser
     * l'appelant désigner lui-même les livres dans lesquels il écrit.
     *
     * Le repli sur `selflow_company_id` a été retiré. C'était une **tolérance
     * de transition**, le temps que les deux applications soient déployées
     * ensemble, et elle rendait vaine la clé elle-même : le corps de la requête
     * redevenait la source, c'est-à-dire que l'appelant désignait lui-même les
     * livres dans lesquels il écrit. Elle est tombée avec ses trois jumelles.
     *
     * Rendre `null` ici n'est plus qu'un cas de défense en profondeur : les
     * deux routes de déversement passent par `cle.entreprise`, qui refuse déjà
     * en 401 (Unauthorized — non authentifié) l'appel sans en-tête.
     */
    private static function entrepriseDeLaRequete(Request $request): ?Company
    {
        $entreprise = $request->attributes->get('entreprise_liee');

        return $entreprise instanceof Company ? $entreprise : null;
    }

    /**
     * Date la **réception** d'un déversement accepté.
     *
     * Selflow affiche cette date à l'entreprise, et il l'écrivait jusqu'ici au
     * moment de l'*envoi* : elle datait une réception qui n'avait pas eu lieu —
     * un déversement refusé, ou perdu en route, laissait quand même « dernière
     * synchronisation : aujourd'hui » à l'écran.
     */
    private static function daterLaReception(Company $company, ?string $origine = 'SELFLOW'): void
    {
        // Chaque liaison historique date sa propre réception. Une application
        // COMPTA-APK la date dans le registre (`last_deposit_at`, posé par le
        // filtre) : elle ne doit pas écrire « dernière synchronisation SELFLOW :
        // aujourd'hui » à la place de SELFLOW, comme elle le faisait.
        $colonne = match ($origine) {
            SourceDeversement::GESTION_DE_SITES => 'gestionsites_last_deposit_at',
            SourceDeversement::SELFLOW, null    => 'selflow_last_deposit_at',
            default                             => null,
        };
        if ($colonne) {
            $company->forceFill([$colonne => now()])->save();
        }
    }

    /**
     * `registerEnterprise` a été retirée avec sa route.
     *
     * `POST /api/external/companies/provision` la remplace
     * (`ExternalCompanyController`). Trois raisons, dans cet ordre :
     *
     * - elle exigeait `admin_password` : le superadministrateur Selflow
     *   choisissait le mot de passe du compte d'un client, et cette valeur
     *   traversait la passerelle **en clair** dans le corps de la requête ;
     * - elle acceptait `selflow_sync_key` depuis le corps — c'est-à-dire que
     *   l'appelant choisissait lui-même le laissez-passer que Comptaflow allait
     *   ensuite reconnaître. La clé est désormais générée ici ;
     * - plus rien ne l'appelait depuis Selflow dans ce sens.
     *
     * ⚠️ La route **homonyme de Selflow** reste en place : Comptaflow l'appelle
     * toujours pour créer une entreprise *chez Selflow*
     * (`SuperAdminCompanyController`, `SuperAdminLiaisonController`). Les deux
     * portent le même chemin de chaque côté de la passerelle.
     */

    /**
     * Crée une entreprise dans SELFLOW depuis COMPTAFLOW.
     * (Utilisé dans l'autre sens — endpoint miroir appelé par COMPTAFLOW.)
     * POST /api/external/status
     */
    public function syncStatus(Request $request)
    {
        // `app.external_sync_secret` n'existe pas dans config/app.php : c'était
        // donc toujours la valeur de repli — « selflow-local-secret », en clair
        // dans le dépôt — qui faisait foi ici, quoi qu'on mette dans le .env.
        // Ce point d'entrée restait ouvert sur une clé publique pendant que les
        // cinq autres étaient refermés. Même source que partout ailleurs.
        $expectedSecret = config('external_sync.external_sync_secret');
        $providedSecret = $request->input('secret') ?? $request->header('X-Sync-Secret');
        if (!self::secretValide($providedSecret, $expectedSecret)) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
        }

        $company = Company::where('selflow_company_id', $request->selflow_company_id)->first();
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise non trouvée.'], 404);
        }

        return response()->json([
            'success'    => true,
            'company_id' => $company->id,
            'status'     => $company->selflow_sync_status,
        ]);
    }

    /**
     * Lie a posteriori une entreprise Selflow avec une entreprise COMPTAFLOW existante via sa clé.
     * POST /api/external/link-company
     */
    public function linkCompany(Request $request)
    {
        $appId = $request->attributes->get('integration_application_id');
        $company = $request->attributes->get('entreprise_liee');

        if ($appId) {
            $app = DB::table('integration_applications')->where('id', $appId)->first();
            if (!$app || $app->code !== 'selflow') {
                return response()->json(['success' => false, 'message' => 'Cet endpoint de réception du référentiel est réservé à SELFLOW.'], 403);
            }
        } else {
            // En mode historique, integration.auth a déjà vérifié X-Company-Key
            // et résolu le dossier. Ce parcours reste exclusivement SELFLOW.
            if (strtoupper((string) $request->attributes->get('integration_origine', '')) !== 'SELFLOW') {
                return response()->json(['success' => false, 'message' => 'Cet endpoint est réservé à SELFLOW.'], 403);
            }
        }

        $request->validate([
            'selflow_company_id' => 'required|integer',
            'clients' => 'nullable|array',
            'fournisseurs' => 'nullable|array',
        ]);

        if (!$company instanceof Company) {
            return response()->json(['success' => false, 'message' => 'Aucun dossier COMPTAFLOW authentifié.'], 401);
        }

        // L'identifiant Selflow décrit la liaison existante ; il ne sélectionne
        // jamais le dossier COMPTAFLOW, déjà résolu par le middleware.
        if ($company->selflow_company_id !== null
            && (int) $company->selflow_company_id !== (int) $request->selflow_company_id) {
            return response()->json(['success' => false, 'message' => 'Cette liaison appartient déjà à une autre entreprise SELFLOW.'], 403);
        }

        DB::beginTransaction();
        try {
            $company->update([
                'selflow_company_id' => $request->selflow_company_id,
                'selflow_sync_status' => 'active',
            ]);

            // Compatibilité de l'ancien contrat : si un client transmet encore
            // ces tableaux, ils sont traités comme avant. Le connecteur actuel
            // n'en transmet aucun ; il reçoit uniquement le référentiel COMPTAFLOW.
            if ($request->has('clients') && is_array($request->clients)) {
                $compteGeneralClient = \App\Models\PlanComptable::where('company_id', $company->id)
                    ->where('numero_de_compte', 'like', '411%')->first();
                foreach ($request->clients as $client) {
                    $intitule = strtoupper($client['nom'] ?? '');
                    if (empty($intitule)) continue;
                    $exists = \App\Models\PlanTiers::where('company_id', $company->id)
                        ->where('type_de_tiers', 'client')->where('intitule', $intitule)->first();
                    if (!$exists) {
                        $num = $this->generateNextTierNumber($company, '411', $intitule);
                        \App\Models\PlanTiers::create([
                            'numero_de_tiers' => $num, 'intitule' => $intitule,
                            'type_de_tiers' => 'client', 'compte_general' => $compteGeneralClient?->id,
                            'user_id' => $company->user_id, 'company_id' => $company->id,
                            'numero_original' => $client['id'] ?? null,
                        ]);
                    } elseif (!empty($client['id']) && !$exists->numero_original) {
                        $exists->update(['numero_original' => $client['id']]);
                    }
                }
            }

            if ($request->has('fournisseurs') && is_array($request->fournisseurs)) {
                $compteGeneralFourn = \App\Models\PlanComptable::where('company_id', $company->id)
                    ->where('numero_de_compte', 'like', '401%')->first();
                foreach ($request->fournisseurs as $fourn) {
                    $intitule = strtoupper($fourn['nom'] ?? '');
                    if (empty($intitule)) continue;
                    $exists = \App\Models\PlanTiers::where('company_id', $company->id)
                        ->where('type_de_tiers', 'fournisseur')->where('intitule', $intitule)->first();
                    if (!$exists) {
                        $num = $this->generateNextTierNumber($company, '401', $intitule);
                        \App\Models\PlanTiers::create([
                            'numero_de_tiers' => $num, 'intitule' => $intitule,
                            'type_de_tiers' => 'fournisseur', 'compte_general' => $compteGeneralFourn?->id,
                            'user_id' => $company->user_id, 'company_id' => $company->id,
                            'numero_original' => $fourn['id'] ?? null,
                        ]);
                    } elseif (!empty($fourn['id']) && !$exists->numero_original) {
                        $exists->update(['numero_original' => $fourn['id']]);
                    }
                }
            }

            DB::commit();

            $planComptable = \App\Models\PlanComptable::where('company_id', $company->id)
                ->select('id', 'numero_de_compte', 'intitule', 'numero_original')->get();
            $codesJournaux = \App\Models\CodeJournal::where('company_id', $company->id)
                ->get()->map(function ($cj) {
                    $compteNumero = null;
                    if ($cj->type === 'Trésorerie') {
                        $compteNumero = $cj->compte_de_contrepartie;
                        if (!$compteNumero && $cj->account) $compteNumero = $cj->account->numero_de_compte;
                    }
                    if (!$compteNumero) {
                        $compteNumero = $cj->type === 'Achats' ? '601000' : ($cj->type === 'Ventes' ? '701000' : '471000');
                    }
                    return [
                        'id' => $cj->id, 'code_journal' => $cj->code_journal,
                        'numero_original' => $cj->numero_original, 'intitule' => $cj->intitule,
                        'type' => $cj->type, 'compte_de_tresorerie' => $cj->compte_de_tresorerie,
                        'compte_numero' => $compteNumero,
                    ];
                });
            $tiers = \App\Models\PlanTiers::where('company_id', $company->id)->with('compte')
                ->get()->map(function ($t) {
                    return [
                        'id' => $t->id, 'numero_de_tiers' => $t->numero_de_tiers,
                        'intitule' => $t->intitule, 'type_de_tiers' => $t->type_de_tiers,
                        'numero_original' => $t->numero_original,
                        'compte_general' => $t->compte ? $t->compte->numero_de_compte : null,
                        'compte_numero' => $t->compte ? $t->compte->numero_de_compte : null,
                        'compte_original' => $t->compte ? $t->compte->numero_original : null,
                    ];
                });

            return response()->json([
                'success' => true, 'company_id' => $company->id,
                'plan_comptable' => $planComptable, 'codes_journaux' => $codesJournaux,
                'tiers' => $tiers, 'message' => 'Référentiel COMPTAFLOW transmis à SELFLOW.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('ExternalSync linkCompany error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Erreur lors de la réception du référentiel.'], 500);
        }
    }
    /**
     * Génère le numéro de tiers suivant selon la logique COMPTAFLOW.
     */
    private function generateNextTierNumber($company, $prefix, $intitule)
    {
        $digits = $company->tier_digits ?? 8;
        $idType = $company->tier_id_type ?? 'numeric';

        if ($idType === 'numeric') {
            $base = $prefix;
        } else {
            $cleanName = strtoupper(preg_replace('/[^a-zA-Z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $intitule)));
            $namePart = substr($cleanName, 0, 3);
            if (strlen($namePart) < 1) $namePart = 'XXX';
            $base = $prefix . $namePart;
        }

        $availableSpace = max(0, $digits - strlen($base));
        if ($availableSpace === 0) {
            return substr($base, 0, $digits);
        }

        $existingTiers = \App\Models\PlanTiers::where('company_id', $company->id)
            ->where('numero_de_tiers', 'like', $base . '%')
            ->get();

        $maxSeq = 0;
        foreach ($existingTiers as $tier) {
            $suffix = substr($tier->numero_de_tiers, strlen($base));
            if (is_numeric($suffix)) {
                $maxSeq = max($maxSeq, (int)$suffix);
            }
        }

        $seq = $maxSeq + 1;
        $nextId = $base . str_pad($seq, $availableSpace, '0', STR_PAD_LEFT);
        if (strlen($nextId) > $digits) {
            $nextId = substr($nextId, 0, $digits);
        }

        return $nextId;
    }

    /**
     * Déverse des écritures de Selflow vers COMPTAFLOW.
     * POST /api/external/ecritures/deverser
     */
    /**
     * Regroupe sous un seul numéro de saisie les lignes d'une opération Selflow
     * arrivées une par une.
     *
     * Avant le 06/10/2026, chaque ligne déversée devenait sa propre pièce.
     * Selflow envoie ici, opération par opération, la liste des clés de ses
     * lignes ; on leur donne un numéro commun. Rien n'est créé ni supprimé, et
     * les montants ne bougent pas.
     *
     * Une opération n'est regroupée que si **toutes** ses lignes sont là et
     * qu'elle tombe juste : regrouper une moitié d'opération ferait une pièce
     * déséquilibrée de plus, sous un numéro qui aurait l'air d'aller bien.
     * Rejouer est sans effet : une opération déjà regroupée est reconnue.
     */
    public function regrouperEcritures(Request $request)
    {
        // Le dossier est déjà authentifié et résolu par le middleware
        // cle.entreprise. Aucun secret partagé ni company_id dans le JSON.
        $request->validate([
            'operations'              => 'required|array|max:500',
            'operations.*.operation'  => 'required|string|max:64',
            'operations.*.cles'       => 'required|array|min:2',
            'operations.*.cles.*'     => 'required|string|max:64',
        ]);

        $company = self::entrepriseDeLaRequete($request);

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise non trouvée ou non connectée.'], 404);
        }

        // Les clés reçues sont rangées dans l'espace de la source avant toute
        // recherche : une source ne peut regrouper que ses propres lignes, et
        // jamais sous le numéro d'une opération d'une autre source.
        $source = SourceDeversement::deLaRequete($request, $company);

        $bilan = ['regroupees' => 0, 'deja' => 0, 'refus' => []];

        foreach ($request->input('operations') as $op) {
            [$operation, $motif] = $source->cle($op['operation']);
            if (!$operation) {
                $bilan['refus'][] = $op['operation'] . ' : ' . $motif;
                continue;
            }

            $cles = [];
            foreach (array_unique($op['cles']) as $brute) {
                [$cle, $motif] = $source->cle($brute);
                if (!$cle) {
                    $bilan['refus'][] = $op['operation'] . ' : ' . $motif;
                    continue 2;
                }
                $cles[] = $cle;
            }

            $lignes = EcritureComptable::where('company_id', $company->id)
                ->whereIn('cle_selflow', $cles)
                ->get();

            if ($lignes->count() !== count($cles)) {
                $bilan['refus'][] = $op['operation'] . ' : ' . $lignes->count() . ' ligne(s) sur ' . count($cles) . ' reçues';
                continue;
            }

            if (self::centimes($lignes->sum('debit')) !== self::centimes($lignes->sum('credit'))) {
                $bilan['refus'][] = $op['operation'] . ' : opération déséquilibrée';
                continue;
            }

            if ($lignes->pluck('n_saisie')->unique()->count() === 1
                && $lignes->every(fn ($l) => $l->operation_selflow === $operation)) {
                $bilan['deja']++;
                continue;
            }

            $premiere = $lignes->sortBy('id')->first();
            $numero = self::numeroDeLOperation($company, $source, $operation, $op['operation'])
                ?? self::numeroNeuf($company, $premiere->date);

            EcritureComptable::whereIn('id', $lignes->pluck('id'))->update([
                'n_saisie'          => $numero,
                'operation_selflow' => $operation,
            ]);

            $bilan['regroupees']++;
        }

        return response()->json(['success' => true] + $bilan);
    }

    /**
     * Le numéro de saisie déjà donné à une opération de **cette** source.
     *
     * Cherché sous la clé préfixée, puis — pour les lignes reçues avant que
     * l'opération ne soit préfixée (GESTION-DE-SITES rangeait `OP12` tel quel
     * jusqu'au 01/12/2026) — sous la clé brute, **mais seulement parmi les
     * lignes de cette source** : l'`OP12` d'une autre source porte un autre
     * numéro, et le reprendre fondrait deux pièces en une.
     */
    private static function numeroDeLOperation(Company $company, SourceDeversement $source, string $operation, ?string $brute): ?string
    {
        $numero = EcritureComptable::where('company_id', $company->id)
            ->where('operation_selflow', $operation)
            ->value('n_saisie');

        if ($numero || !$brute || $brute === $operation) {
            return $numero;
        }

        return EcritureComptable::where('company_id', $company->id)
            ->where('operation_selflow', $brute)
            ->where('cle_selflow', 'like', $source->motif())
            ->value('n_saisie');
    }

    /**
     * Un numéro de saisie qu'aucune ligne du dossier ne porte encore.
     *
     * `NumerotationSaisie` garde en mémoire la dernière séquence servie et ne
     * relit plus la base ensuite : deux déversements concurrents — SELFLOW et
     * GESTION-DE-SITES au même instant — pouvaient donc recevoir le même
     * numéro, et deux opérations de deux sources se seraient fondues en une
     * pièce. Le verrou posé sur le dossier par `deverserEcritures` sérialise
     * les déversements ; cette vérification couvre le reste.
     */
    private static function numeroNeuf(Company $company, $date): string
    {
        do {
            $numero = NumerotationSaisie::global($company->id, null, $date);
        } while (EcritureComptable::where('company_id', $company->id)->where('n_saisie', $numero)->exists());

        return $numero;
    }

    /**
     * Un montant en centimes, pour comparer débit et crédit sans les erreurs
     * de la virgule flottante. Rien n'est arrondi à l'enregistrement : ce
     * n'est qu'une mesure d'égalité.
     */
    private static function centimes($montant): int
    {
        return (int) round(((float) $montant) * 100);
    }

    /**
     * L'exercice qui contient une date, ou le motif pour lequel la ligne ne
     * peut pas y entrer.
     *
     * On prenait l'exercice **actif** du dossier, quelle que soit la date de
     * l'écriture : une pièce de décembre 2025 arrivée en février 2026 se
     * rangeait dans 2026, et une pièce postérieure à la clôture entrait dans
     * un exercice clos. C'est la date qui choisit l'exercice.
     *
     * @return array{0: ?ExerciceComptable, 1: ?string}
     */
    private static function exerciceDeLaDate(Company $company, string $date, array &$cache): array
    {
        if (array_key_exists($date, $cache)) {
            return $cache[$date];
        }

        $exercice = ExerciceComptable::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('date_debut', '<=', $date)
            ->whereDate('date_fin', '>=', $date)
            ->orderByDesc('date_debut')
            ->first();

        if (!$exercice) {
            return $cache[$date] = [null, sprintf('la date du %s est hors de tout exercice du dossier',
                \Carbon\Carbon::parse($date)->format('d/m/Y'))];
        }

        if ($exercice->cloturer) {
            return $cache[$date] = [null, sprintf('l\'exercice du %s au %s est clos',
                \Carbon\Carbon::parse($exercice->date_debut)->format('d/m/Y'),
                \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y'))];
        }

        return $cache[$date] = [$exercice, null];
    }

    public function deverserEcritures(Request $request)
    {
        // Le middleware cle.entreprise a déjà authentifié la clé et résolu
        // le dossier cible. Les identifiants de société ne font pas partie
        // du payload métier.
        $request->validate([
            'ecritures'          => 'required|array',
            // Selflow déverse désormais une **opération entière** en un appel,
            // et non ligne par ligne. Quand il le dit, une seule ligne refusée
            // fait refuser le tout : une opération à moitié chez nous est un
            // débit sans son crédit, et une balance qui ne balance plus.
            'atomique'           => 'sometimes|boolean',
            'operation'          => 'sometimes|nullable|string|max:100',
        ]);

        $atomique = $request->boolean('atomique');
        $origine = $request->attributes->get('integration_origine', SourceDeversement::SELFLOW);

        $company = self::entrepriseDeLaRequete($request);

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise non trouvée ou non connectée.'], 404);
        }

        // L'identité source est issue de la liaison enregistrée, jamais du JSON.
        $source = SourceDeversement::deLaRequete($request, $company);

        if (!ExerciceComptable::withoutGlobalScopes()->where('company_id', $company->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Aucun exercice comptable trouvé pour cette entreprise.'], 422);
        }

        $count = 0;
        $ignorees = 0;
        $refus = [];
        $desaccords = [];
        $exercices = [];

        // ── Le numéro de saisie est celui de l'OPÉRATION, pas de la ligne ──
        //
        // Toutes les lignes d'une même opération partagent un numéro, attribué
        // à la convention du dossier ; l'opération d'origine reste dessous,
        // dans `operation_selflow` — **préfixée par sa source**, comme la clé
        // de ligne. Rangée brute, l'`OP7` de GESTION-DE-SITES retrouvait le
        // numéro de l'`OP7` d'une autre source, et deux pièces n'en faisaient
        // plus qu'une (écart relevé le 25/11).
        //
        // Une opération déjà commencée chez nous — envoi précédent
        // partiellement accepté — garde son numéro : la suite s'y rattache.
        $numerosDesOperations = [];
        $numeroSansOperation = null;

        DB::beginTransaction();
        try {
            // Un déversement à la fois par dossier : la numérotation lit la
            // plus grande séquence en base, et deux sources qui la liraient au
            // même instant recevraient le même numéro.
            Company::withoutGlobalScopes()->whereKey($company->id)->lockForUpdate()->first();
            NumerotationSaisie::oublierReservations();

            $aRanger = [];

            foreach (array_values((array) $request->ecritures) as $index => $ec) {
                $ec = (array) $ec;
                $refPiece = $ec['reference_document'] ?? '';
                $nom = 'ligne ' . ($index + 1) . ($refPiece !== '' ? ' (' . $refPiece . ')' : '');
                $libelle = $ec['libelle'] ?? '';
                $debitVal = $ec['debit'] ?? 0;
                $creditVal = $ec['credit'] ?? 0;

                // ── Idempotence, par clé préfixée ──
                //
                // Rejouer une synchronisation — après une coupure réseau, après
                // un retry — ne duplique rien : la ligne est reconnue à sa clé,
                // et sa clé ne peut appartenir qu'à sa source.
                [$cle, $motif] = $source->cle($ec['cle_source'] ?? $ec['cle_selflow'] ?? null);
                if ($motif) {
                    $refus[] = $nom . ' : ' . $motif;
                    continue;
                }

                $operationBrute = $ec['operation_source'] ?? $ec['operation_selflow'] ?? null;
                if (!$operationBrute && $request->filled('operation')) {
                    $operationBrute = 'OP' . $request->input('operation');
                }
                [$operation, $motif] = $source->cle($operationBrute);
                if ($motif) {
                    $refus[] = $nom . ' : ' . $motif;
                    continue;
                }

                if ($cle && EcritureComptable::where('company_id', $company->id)
                        ->where('cle_selflow', $cle)->exists()) {
                    $ignorees++;
                    $aRanger[] = ['ignoree' => true, 'operation' => $operation, 'debit' => $debitVal, 'credit' => $creditVal];
                    continue;
                }

                // ── Les montants ──
                if (!is_numeric($debitVal) || !is_numeric($creditVal) || $debitVal < 0 || $creditVal < 0) {
                    $refus[] = $nom . ' : montants invalides (nombres positifs attendus au débit et au crédit)';
                    continue;
                }

                // ── Un compte par ligne ──
                //
                // `compte_debit` l'emportait en silence quand les deux étaient
                // remplis : le second compte disparaissait, avec la moitié de
                // l'opération qu'il portait. Une ligne porte un compte, et son
                // montant d'un seul côté — la règle que SELFLOW applique déjà
                // avant d'envoyer.
                $compteDebit = trim((string) ($ec['compte_debit'] ?? ''));
                $compteCredit = trim((string) ($ec['compte_credit'] ?? ''));

                if ($compteDebit !== '' && $compteCredit !== '') {
                    $refus[] = $nom . ' : deux comptes sur une même ligne (compte_debit ' . $compteDebit
                        . ' et compte_credit ' . $compteCredit . ') ; une ligne ne porte qu\'un compte';
                    continue;
                }

                if (self::centimes($debitVal) > 0 && self::centimes($creditVal) > 0) {
                    $refus[] = $nom . ' : débit et crédit sur une même ligne ; une ligne ne porte qu\'un côté';
                    continue;
                }

                $accountCode = $compteDebit !== '' ? $compteDebit : $compteCredit;

                if ($accountCode === '') {
                    $refus[] = $nom . ' : aucun compte';
                    continue;
                }

                // ── La date, et l'exercice qu'elle désigne ──
                $date = (string) ($ec['date_ecriture'] ?? '');
                if ($date === '' || strtotime($date) === false) {
                    $refus[] = $nom . ' : date d\'écriture absente ou invalide';
                    continue;
                }
                $date = \Carbon\Carbon::parse($date)->toDateString();

                [$exercice, $motif] = self::exerciceDeLaDate($company, $date, $exercices);
                if (!$exercice) {
                    $refus[] = $nom . ' : ' . $motif;
                    continue;
                }

                // L'exercice annoncé par la source doit recouvrir celui de la
                // date : sinon les deux balances divergent sans qu'aucun écran
                // ne le dise. Comparé ici à l'exercice **de la date**, et non
                // plus à l'exercice actif du dossier.
                if ($desaccord = self::desaccordDExercice($exercice, $request->input('exercice_debut'), $request->input('exercice_fin'))) {
                    $desaccords[$desaccord] = true;
                    continue;
                }

                // ── Le journal ──
                //
                // Un code inconnu retombait sur **le premier journal de la
                // liste** : une vente pouvait ainsi atterrir au journal de
                // caisse. Le journal de Comptaflow fait foi, mais un code
                // qu'il ne connaît pas est une erreur à signaler, pas à
                // rattraper au hasard. Cherché à la convention du dossier puis
                // sur le code d'origine (`numero_original`).
                $cjCode = $ec['code_journal'] ?? null;
                $codeJournal = $cjCode
                    ? UniformisationImport::journal($company, $cjCode)
                    : null;

                if (!$codeJournal) {
                    $refus[] = $nom . ' : journal « ' . ($cjCode ?? '—') . ' » inconnu';
                    continue;
                }

                $aRanger[] = [
                    'ignoree' => false, 'ec' => $ec, 'cle' => $cle, 'operation' => $operation,
                    'operation_brute' => $operationBrute, 'exercice' => $exercice, 'date' => $date,
                    'journal' => $codeJournal, 'compte' => $accountCode, 'libelle' => $libelle,
                    'reference' => $refPiece, 'debit' => $debitVal, 'credit' => $creditVal,
                ];
            }

            if ($desaccords) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'count'   => 0,
                    'refus'   => array_keys($desaccords),
                    'message' => implode(' ', array_keys($desaccords)),
                ], 409);
            }

            // ── L'équilibre, en mode atomique ──
            //
            // Une opération entière qui ne balance pas est une erreur de la
            // source : la ranger ferait une pièce boiteuse sous un numéro qui
            // aurait l'air d'aller bien. Vérifié opération par opération, sur
            // tout ce qui est reçu — lignes déjà présentes comprises.
            if ($atomique && !$refus) {
                $soldes = [];
                foreach ($aRanger as $ligne) {
                    $op = $ligne['operation'] ?? '';
                    $soldes[$op] = ($soldes[$op] ?? 0)
                        + self::centimes($ligne['debit']) - self::centimes($ligne['credit']);
                }
                foreach ($soldes as $op => $solde) {
                    if ($solde !== 0) {
                        $refus[] = sprintf('opération %s déséquilibrée : écart de %s entre débit et crédit',
                            $op !== '' ? $op : '(sans clé d\'opération)',
                            number_format(abs($solde) / 100, 2, ',', ' '));
                    }
                }
            }

            /*
             * L'opération passe entière, ou pas du tout.
             *
             * Un refus partiel est une raison suffisante de tout annuler :
             * mieux vaut une opération absente, que la reprise de la source
             * repassera, qu'une opération boiteuse que personne ne verra.
             */
            if ($atomique && $refus) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'count'   => 0,
                    'refus'   => $refus,
                    'message' => "Opération refusée en entier : " . count($refus)
                        . " motif(s) sur " . count($request->ecritures)
                        . " ligne(s) reçue(s). Rien n'a été enregistré.",
                ], 422);
            }

            foreach ($aRanger as $ligne) {
                if ($ligne['ignoree']) {
                    continue;
                }

                $ec = $ligne['ec'];
                $planComptable = self::compteGeneral($company, $ligne['compte'], $ligne['libelle']);
                $planTiersId = self::tiers($company, $ec['compte_tiers'] ?? null, $planComptable->id);

                // Le numéro de saisie : celui de l'opération, dans l'espace de
                // la source ; à défaut d'opération, un numéro neuf — commun à
                // tout l'envoi en mode atomique, propre à la ligne sinon. Plus
                // jamais la référence de pièce : « FA-042 » existe chez deux
                // sources, et les deux pièces se seraient fondues.
                if ($ligne['operation']) {
                    $nSaisie = $numerosDesOperations[$ligne['operation']] ??=
                        self::numeroDeLOperation($company, $source, $ligne['operation'], $ligne['operation_brute'])
                        ?? self::numeroNeuf($company, $ligne['date']);
                } elseif ($atomique) {
                    $nSaisie = $numeroSansOperation ??= self::numeroNeuf($company, $ligne['date']);
                } else {
                    $nSaisie = self::numeroNeuf($company, $ligne['date']);
                }

                EcritureComptable::create([
                    'company_id'              => $company->id,
                    'user_id'                 => $company->user_id,
                    'exercices_comptables_id' => $ligne['exercice']->id,
                    'code_journal_id'         => $ligne['journal']->id,
                    'date'                    => $ligne['date'],
                    'description_operation'   => $ligne['libelle'],
                    'reference_piece'         => $ligne['reference'],
                    'n_saisie'                => $nSaisie,
                    'cle_selflow'             => $ligne['cle'],
                    'operation_selflow'       => $ligne['operation'],
                    'plan_comptable_id'       => $planComptable->id,
                    'plan_tiers_id'           => $planTiersId,
                    'debit'                   => $ligne['debit'],
                    'credit'                  => $ligne['credit'],
                    'statut'                  => 'approved',
                ]);

                $count++;
            }

            self::daterLaReception($company, $origine);

            DB::commit();

            // Le compte rendu dit ce qui est passé, ce qui était déjà là, et
            // ce qui a été refusé. Une synchronisation qui annonce « succès »
            // en ayant écarté la moitié des lignes est pire qu'un échec.
            return response()->json([
                'success'  => true,
                'count'    => $count,
                'ignorees' => $ignorees,
                'refus'    => $refus,
                'source'   => rtrim($source->espace, '-'),
                'message'  => "$count écriture(s) déversée(s)"
                    . ($ignorees ? ", $ignorees déjà présente(s)" : '')
                    . ($refus ? ', ' . count($refus) . ' refusée(s)' : '')
                    . '.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('ExternalSync deverserEcritures error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Erreur lors du déversement : ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reçoit le référentiel d'une entreprise Selflow : plan comptable, codes
     * journaux, plan de tiers.
     * POST /api/external/referentiel/deverser
     *
     * **Selflow déverse ; Comptaflow reçoit.** Le code faisait exactement
     * l'inverse : Selflow appelait `link-company`, recopiait chez lui le plan
     * comptable de Comptaflow, puis supprimait ce qui n'y figurait pas — une
     * entreprise dont le comptable n'avait pas encore rempli son plan chez
     * Comptaflow se retrouvait dépouillée du sien. Cette méthode-là a été
     * retirée de Selflow ; celle-ci la remplace, dans l'autre sens.
     *
     * Deux règles gouvernent tout ce qui suit :
     *
     * - **amorcer quand Comptaflow est vide.** Une entreprise qui arrive avec
     *   ses 38 comptes, ses 10 journaux et ses tiers n'a pas à les ressaisir ;
     * - **ne rien écraser quand il ne l'est pas.** Ce que le comptable a saisi
     *   ou corrigé chez Comptaflow fait foi : une ligne déjà en place n'est
     *   jamais réécrite, seuls ses champs restés vides sont complétés. Et
     *   **rien n'est supprimé** — c'était la faute de l'ancien sens, à ne pas
     *   reproduire en miroir : un compte absent du déversement peut avoir été
     *   créé par le comptable, ou porter des écritures.
     *
     * L'ordre compte : le plan comptable, puis les journaux, puis les tiers —
     * un tiers renvoie à son compte général par une clé étrangère, il doit
     * exister avant lui.
     */
    /**
     * Réaffecter les anciennes écritures d'un compte source vers son nouveau
     * compte COMPTAFLOW, après réception du nouveau référentiel.
     *
     * Seuls les identifiants de comptes sont changés. Les montants, dates,
     * journaux, pièces et libellés restent strictement identiques.
     */
    public function propagerComptes(Request $request)
    {
        $request->validate([
            'remplacements' => 'required|array|min:1|max:100',
            'remplacements.*.ancien_numero' => 'required|string|max:30',
            'remplacements.*.nouveau_numero' => 'required|string|max:30',
        ]);

        $company = self::entrepriseDeLaRequete($request);
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Dossier non résolu par la clé de liaison.'], 404);
        }

        $resolus = [];
        $vus = [];

        foreach ($request->input('remplacements', []) as $remplacement) {
            $ancienNumero = trim((string) $remplacement['ancien_numero']);
            $nouveauNumero = trim((string) $remplacement['nouveau_numero']);

            if ($ancienNumero === '' || $nouveauNumero === '') {
                return response()->json(['success' => false, 'message' => 'Un numéro de compte est vide.'], 422);
            }

            if (isset($vus[$ancienNumero]) && $vus[$ancienNumero] !== $nouveauNumero) {
                return response()->json([
                    'success' => false,
                    'message' => "Le compte source {$ancienNumero} est associé à plusieurs nouveaux comptes.",
                ], 422);
            }
            $vus[$ancienNumero] = $nouveauNumero;

            if ($ancienNumero === $nouveauNumero) {
                continue;
            }

            $ancien = PlanComptable::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('numero_original', $ancienNumero)
                ->first();

            if (!$ancien) {
                $ancien = PlanComptable::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('numero_de_compte', $ancienNumero)
                    ->first();
            }

            $nouveau = PlanComptable::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('numero_original', $nouveauNumero)
                ->first();

            if (!$nouveau) {
                $nouveau = PlanComptable::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('numero_de_compte', $nouveauNumero)
                    ->first();
            }

            if (!$nouveau) {
                return response()->json([
                    'success' => false,
                    'message' => "Le nouveau compte {$nouveauNumero} n'existe pas dans le plan COMPTAFLOW. Transmettez d'abord le référentiel.",
                    'ancien_numero' => $ancienNumero,
                    'nouveau_numero' => $nouveauNumero,
                ], 409);
            }

            if ($ancien && (int) $ancien->id !== (int) $nouveau->id) {
                $resolus[] = [
                    'ancien_numero' => $ancienNumero,
                    'nouveau_numero' => $nouveauNumero,
                    'ancien_id' => $ancien->id,
                    'nouveau_id' => $nouveau->id,
                ];
            }
        }

        // Quand plusieurs applications déversent dans le dossier, une source
        // ne réaffecte que **ses** écritures et ne touche pas aux fiches de
        // tiers, partagées : la renumérotation du plan de SELFLOW ne doit pas
        // déplacer les lignes de GESTION-DE-SITES. Un dossier à une seule
        // source garde le comportement d'origine — ses anciennes lignes,
        // parties avant la clé d'idempotence, n'ont pas de clé à reconnaître.
        $source = SourceDeversement::deLaRequete($request, $company);
        $plusieursSources = SourceDeversement::sourcesActives($company) > 1;

        $bilan = DB::transaction(function () use ($company, $resolus, $source, $plusieursSources) {
            $ecritures = 0;
            $tiers = 0;
            $details = [];

            foreach ($resolus as $ligne) {
                $ecrituresMaj = EcritureComptable::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('plan_comptable_id', $ligne['ancien_id'])
                    ->when($plusieursSources, fn ($q) => $q->where('cle_selflow', 'like', $source->motif()))
                    ->update(['plan_comptable_id' => $ligne['nouveau_id']]);

                $tiersMaj = $plusieursSources ? 0 : PlanTiers::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('compte_general', $ligne['ancien_id'])
                    ->update(['compte_general' => $ligne['nouveau_id']]);

                $ecritures += $ecrituresMaj;
                $tiers += $tiersMaj;
                $details[] = [
                    'ancien_numero' => $ligne['ancien_numero'],
                    'nouveau_numero' => $ligne['nouveau_numero'],
                    'ecritures_mises_a_jour' => $ecrituresMaj,
                    'tiers_mis_a_jour' => $tiersMaj,
                ];
            }

            return [
                'ecritures_mises_a_jour' => $ecritures,
                'tiers_mis_a_jour' => $tiers,
                'perimetre' => $plusieursSources ? 'ecritures_de_la_source' : 'dossier',
                'tiers_partages_non_modifies' => $plusieursSources,
                'remplacements' => $details,
            ];
        }, 5);

        return response()->json([
            'success' => true,
            'message' => 'Les références de comptes historiques ont été propagées sans modifier les montants.',
            ...$bilan,
        ]);
    }

    public function deverserReferentiel(Request $request)
    {
        // Le dossier est résolu exclusivement depuis X-Company-Key.
        // Les identifiants de sociétés et le secret global sont hors payload.
        $request->validate([
            'plan_comptable'        => 'nullable|array',
            'codes_journaux'        => 'nullable|array',
            'tiers'                 => 'nullable|array',
        ]);

        // ── La liaison doit exister ──
        //
        // Le middleware a déjà vérifié X-Company-Key et résolu le dossier.
        // Aucun identifiant reçu dans le JSON ne peut changer ce destinataire.
        $origine = $request->attributes->get('integration_origine', 'SELFLOW');
        $company = self::entrepriseDeLaRequete($request);

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun dossier COMPTAFLOW n’est associé à la clé présentée. Établissez la liaison avant de déverser le référentiel.',
            ], 404);
        }

        // L'import de Comptaflow travaille au nom d'un utilisateur du dossier :
        // c'est lui que l'historique des imports nommera.
        $admin = User::find($company->user_id)
            ?? User::where('company_id', $company->id)->where('role', 'admin')->first();

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => "Le dossier Comptaflow n° {$company->id} n'a pas d'administrateur : "
                    . "l'import ne peut pas travailler en son nom.",
            ], 422);
        }

        $refus = [];

        // ── Les tiers d'une autre source ──
        //
        // Le référentiel de plusieurs sources se dépose dans le même plan de
        // tiers. L'import reconnaît un tiers déjà présent à son numéro
        // d'origine et ne le recrée pas — pas de doublon, rien d'écrasé. Mais
        // deux applications numérotent chacune de leur côté : le `C001` de
        // GESTION-DE-SITES n'est pas forcément le `C001` de SELFLOW. Quand
        // l'intitulé reçu contredit celui de la fiche en place, on le dit, et
        // on ne complète pas cette fiche avec les coordonnées d'un autre.
        $alertes = self::tiersEnConflit($company, (array) $request->input('tiers', []));

        // ── Un déversement est un import ──
        //
        // Le référentiel entrait par une voie à part, qui rangeait les numéros
        // tels que Selflow les nomme, puis par une copie de la normalisation
        // qui donnait `VTE0` là où l'import de Comptaflow donne `VTE1`. Il passe
        // maintenant par l'import lui-même : même préparation, mêmes codes
        // générés, même dédoublonnage, même rangement du numéro d'origine.
        //
        // L'ordre compte, comme à l'écran : un journal de trésorerie renvoie à
        // son compte, et un tiers à son compte collectif.
        try {
            $bilan = [
                'plan_comptable' => self::importer($company, $admin, 'initial',
                    ['numero_de_compte', 'intitule', 'numero_original'],
                    array_map(fn ($l) => [
                        trim((string) ($l['numero_de_compte'] ?? '')),
                        trim((string) ($l['intitule'] ?? '')),
                        trim((string) ($l['numero_original'] ?? $l['numero_de_compte'] ?? '')),
                    ], (array) $request->input('plan_comptable', [])),
                    $refus, [], $origine),

                // Selflow transmet déjà le type métier du journal.
                // Le conserver évite qu'une détection automatique reclasse
                // Banque/Caisse ou Vente/Achat dans un type différent.
                'codes_journaux' => self::importer($company, $admin, 'journals',
                    ['code_journal', 'intitule', 'type', 'compte_de_tresorerie', 'numero_original'],
                    array_map(fn ($l) => [
                        strtoupper(trim((string) ($l['code_journal'] ?? ''))),
                        trim((string) ($l['intitule'] ?? '')),
                        trim((string) ($l['type'] ?? '')),
                        trim((string) ($l['compte_numero'] ?? '')),
                        strtoupper(trim((string) ($l['numero_original'] ?? $l['code_journal'] ?? ''))),
                    ], (array) $request->input('codes_journaux', [])),
                    $refus, [], $origine),

                // Seuls les champs nécessaires passent par l'import : le numéro,
                // l'intitulé, le compte collectif. La catégorie se déduit du
                // préfixe, comme à l'écran.
                'tiers' => self::importer($company, $admin, 'tiers',
                    ['numero_de_tiers', 'intitule', 'compte_general', 'type_de_tiers', 'numero_original'],
                    array_map(fn ($l) => [
                        strtoupper(trim((string) ($l['numero_de_tiers'] ?? ''))),
                        trim((string) ($l['intitule'] ?? '')),
                        trim((string) ($l['compte_general'] ?? '')),
                        strtolower(trim((string) ($l['type_de_tiers'] ?? 'autre'))),
                        strtoupper(trim((string) ($l['numero_original'] ?? $l['numero_de_tiers'] ?? ''))),
                    ], (array) $request->input('tiers', [])),
                    $refus, [], $origine),
            ];

            // Le reste de la fiche d'un tiers ne demande aucune vérification.
            self::completerLesTiers($company, array_filter((array) $request->input('tiers', []),
                fn ($l) => !isset($alertes[strtoupper(trim((string) (((array) $l)['numero_de_tiers'] ?? '')))])));

            self::daterLaReception($company, $origine);
        } catch (\Throwable $e) {
            Log::error('ExternalSync deverserReferentiel error', [
                'company_id' => $company->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du déversement du référentiel : ' . $e->getMessage(),
            ], 500);
        }

        $total = fn (string $cle) => array_sum(array_column($bilan, $cle));

        // Le compte rendu dit ce qui est entré, ce qui était déjà là et ce qui
        // a été écarté. Une synchronisation qui annonce « succès » en ayant
        // laissé la moitié des lignes de côté est pire qu'un échec.
        // Ne pas lancer les écritures si une partie du référentiel a été
        // refusée. Les lignes déjà créées restent protégées contre les doublons ;
        // le rejeu complète les références manquantes.
        if ($refus !== []) {
            return response()->json([
                'success' => false,
                'message' => 'Référentiel incomplet : certaines références Selflow n\'ont pas été acceptées. Corrigez les éléments signalés puis relancez la synchronisation.',
                'refus'   => array_values(array_unique($refus)),
                'alertes' => array_values($alertes),
                'detail'  => $bilan,
            ], 422);
        }

        return response()->json([
            'success'  => true,
            'comptes'  => $bilan['plan_comptable']['recues'],
            'journaux' => $bilan['codes_journaux']['recues'],
            'tiers'    => $bilan['tiers']['recues'],
            'detail'   => $bilan,
            'refus'    => $refus,
            'alertes'  => array_values($alertes),
            'message'  => sprintf(
                '%d compte(s), %d journal(aux) et %d tiers reçus par l\'import : %d créé(s), %d déjà présent(s)%s.',
                $bilan['plan_comptable']['recues'],
                $bilan['codes_journaux']['recues'],
                $bilan['tiers']['recues'],
                $total('creees'),
                $total('deja_la'),
                $refus ? ', ' . count($refus) . ' ligne(s) écartée(s)' : ''
            ),
        ]);
    }

    /**
     * Faire passer des lignes par l'import de Comptaflow.
     *
     * Rien n'est réécrit ici : on dépose les lignes comme l'écran d'import les
     * dépose, avec la correspondance des colonnes que l'écran ferait choisir —
     * elle ne change jamais, puisque Selflow envoie toujours les mêmes champs.
     * Puis `ImportCommitJob` fait ce qu'il fait pour un fichier.
     *
     * La préparation est lue une fois de notre côté, pour **dire** ce que
     * l'import écarte et pourquoi. Le job ne le rapporte pas ligne à ligne, et
     * une ligne écartée sans motif est une ligne perdue.
     *
     * @param list<string> $colonnes les champs de l'import, dans l'ordre des colonnes
     * @param list<list<string>> $lignes
     * @param list<string> $auto les champs laissés à la détection de l'import
     * @return array{recues: int, creees: int, deja_la: int, ecartees: int}
     */
    private static function importer(Company $company, User $admin, string $type, array $colonnes,
        array $lignes, array &$refus, array $auto = [], string $origine = 'SELFLOW'): array
    {
        $lignes = array_values(array_filter($lignes, fn ($l) => ($l[0] ?? '') !== '' || ($l[1] ?? '') !== ''));

        if ($lignes === []) {
            return ['recues' => 0, 'creees' => 0, 'deja_la' => 0, 'ecartees' => 0];
        }

        $mapping = ['_header_index' => 0];
        foreach ($colonnes as $index => $champ) {
            $mapping[$champ] = in_array($champ, $auto, true) ? 'AUTO' : $index;
        }

        $import = ImportStaging::create([
            'company_id' => $company->id,
            'user_id'    => $admin->id,
            'source'     => $origine,
            'type'       => $type,
            'file_name'  => 'Déversement ' . ($origine === 'GESTION_DE_SITES' ? 'GESTION-DE-SITES' : ($origine === 'SELFLOW' ? 'SELFLOW' : $origine)),
            'raw_data'   => array_merge([$colonnes], $lignes),
            'mapping'    => $mapping,
            'status'     => 'staging',
        ]);

        Auth::setUser($admin);
        session()->put('current_company_id', $company->id);

        $apercu  = app(AdminConfigController::class)->importStaging($import->id, true);
        $statuts = collect($apercu['rowsWithStatus'] ?? []);

        foreach ($statuts->where('status', 'error') as $ligne) {
            $source = $lignes[((int) $ligne['index']) - 1] ?? [];
            $refus[] = sprintf('%s « %s » : %s', self::NOMS_D_IMPORT[$type] ?? $type,
                trim(($source[0] ?? '') . ' ' . ($source[1] ?? '')),
                implode(' ', (array) $ligne['errors']));
        }

        ImportCommitJob::dispatchSync($import->id, $admin->id);

        $rapport = $import->fresh()->metadata['commit_report'] ?? [];

        // Sans ligne valide, les erreurs de l'enregistrement répètent celles
        // de l'aperçu, déjà dans $refus.
        if (($rapport['status'] ?? '') === 'error' && $statuts->where('status', 'valid')->isNotEmpty()) {
            foreach ((array) ($rapport['errors'] ?? []) as $erreur) {
                $refus[] = (self::NOMS_D_IMPORT[$type] ?? $type) . ' : ' . $erreur;
            }
        }

        return [
            'recues'   => count($lignes),
            'creees'   => ($rapport['status'] ?? '') === 'success' ? (int) ($rapport['processed_g'] ?? 0) : 0,
            'deja_la'  => $statuts->where('status', 'duplicate')->count(),
            'ecartees' => $statuts->where('status', 'error')->count(),
        ];
    }

    /**
     * Les tiers reçus dont le numéro désigne déjà, dans le dossier, une fiche
     * d'un autre intitulé.
     *
     * @return array<string, string> numéro reçu => avertissement
     */
    private static function tiersEnConflit(Company $company, array $lignes): array
    {
        $normaliser = function (?string $texte): string {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $texte);

            return preg_replace('/[^A-Z0-9]/', '', strtoupper($ascii !== false ? $ascii : (string) $texte));
        };

        $alertes = [];
        foreach ($lignes as $ligne) {
            $ligne = (array) $ligne;
            $numero = strtoupper(trim((string) ($ligne['numero_de_tiers'] ?? '')));
            $intitule = trim((string) ($ligne['intitule'] ?? ''));
            if ($numero === '' || $intitule === '') {
                continue;
            }

            $existant = UniformisationImport::tiers($company,
                strtoupper(trim((string) ($ligne['numero_original'] ?? $numero))));

            if ($existant && $normaliser($existant->intitule) !== $normaliser($intitule)) {
                $alertes[$numero] = sprintf(
                    'Tiers « %s » : le dossier porte déjà ce numéro pour « %s » (reçu : « %s »). '
                    . 'La fiche existante est conservée telle quelle ; vérifiez qu\'il s\'agit bien du même tiers.',
                    $numero, $existant->intitule, $intitule
                );
            }
        }

        return $alertes;
    }

    private const NOMS_D_IMPORT = [
        'initial'  => 'Compte',
        'journals' => 'Journal',
        'tiers'    => 'Tiers',
    ];

    /**
     * Le reste de la fiche d'un tiers : téléphone, adresse, NCC, régime.
     *
     * Rien de comptable n'en dépend, et l'import ne le lit pas. On complète
     * ce qui est resté vide sur le tiers que l'import a rangé — retrouvé par
     * le numéro de Selflow, puisque l'import a régénéré le sien.
     */
    private static function completerLesTiers(Company $company, array $lignes): void
    {
        foreach ($lignes as $ligne) {
            $ligne = (array) $ligne;
            $numero = strtoupper(trim((string) ($ligne['numero_de_tiers'] ?? '')));
            $informations = self::informationsDuTiers((array) ($ligne['informations'] ?? []));

            if ($numero === '' || $informations === []) {
                continue;
            }

            $tiers = UniformisationImport::tiers($company, $numero);

            if ($tiers) {
                self::completer($tiers, $informations);
            }
        }
    }

    /**
     * Les informations non comptables d'un tiers, ramenées aux colonnes de
     * `plan_tiers`. Ce que l'on ne sait pas ranger est ignoré : `informations`
     * est un dépôt libre côté Selflow, et rien de comptable n'en dépend.
     */
    private static function informationsDuTiers(array $informations): array
    {
        $alias = [
            'telephone'           => 'telephone',
            'tel'                 => 'telephone',
            'phone'               => 'telephone',
            'email'               => 'email',
            'courriel'            => 'email',
            'mail'                => 'email',
            'adresse'             => 'adresse',
            'address'             => 'adresse',
            'ncc'                 => 'ncc',
            'rccm'                => 'rccm',
            'compte_contribuable' => 'compte_contribuable',
            'regime'              => 'regime',
            'regime_imposition'   => 'regime',
        ];

        $colonnes = [];

        foreach ($informations as $cle => $valeur) {
            if (!is_scalar($valeur)) {
                continue;
            }

            $valeur = trim((string) $valeur);

            if ($valeur === '') {
                continue;
            }

            $normalisee = strtolower(trim((string) $cle));

            if (isset($alias[$normalisee])) {
                $colonnes[$alias[$normalisee]] = $valeur;
            }
        }

        return $colonnes;
    }

    /**
     * Remplit les champs restés vides d'une ligne existante, et **ceux-là
     * seuls**.
     *
     * C'est la règle du déversement : ce que le comptable a saisi chez
     * Comptaflow lui appartient, ce qui manque peut venir de Selflow.
     *
     * @return bool vrai si quelque chose a été écrit
     */
    private static function completer($modele, array $valeurs): bool
    {
        $aRemplir = [];

        foreach ($valeurs as $colonne => $valeur) {
            if ($valeur === null || $valeur === '') {
                continue;
            }

            $actuel = $modele->{$colonne};

            if ($actuel === null || $actuel === '') {
                $aRemplir[$colonne] = $valeur;
            }
        }

        if (!$aRemplir) {
            return false;
        }

        $modele->fill($aRemplir)->save();

        return true;
    }

    /**
     * Liste toutes les entreprises COMPTAFLOW (pour le module Liaison SuperAdmin de SELFLOW).
     * POST /api/external/list-companies
     */
    public function listCompanies(Request $request)
    {
        $expectedSecret = config('external_sync.external_sync_secret');
        $providedSecret = $request->input('secret') ?? $request->header('X-Sync-Secret');

        if (!self::secretValide($providedSecret, $expectedSecret)) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
        }

        $companies = Company::all()->map(function ($c) {
            $admin = User::where('company_id', $c->id)->where('role', 'admin')->first();
            return [
                'id'                   => $c->id,
                'nom'                  => $c->company_name,
                'email'                => $c->email_adresse,
                'telephone'            => $c->phone_number,
                'adresse'              => $c->adresse,
                'rccm'                 => $c->rccm,
                'ncc'                  => $c->ncc,
                'regime'               => $c->regime,
                'forme_juridique'      => $c->juridique_form,
                'gerant_nom'           => $admin ? $admin->name : null,
                'gerant_prenom'        => $admin ? $admin->last_name : null,
                'created_at'           => $c->created_at ? $c->created_at->format('d/m/Y') : null,
                'admin_email'          => $admin ? $admin->email_adresse : null,
                'is_linked'            => !empty($c->selflow_company_id),
                'selflow_status'       => $c->selflow_sync_status ?? 'inactive',
            ];
        });

        return response()->json([
            'success'   => true,
            'companies' => $companies,
        ]);
    }

    /**
     * Retourne les informations d'une entreprise COMPTAFLOW.
     * POST /api/external/company-info
     */
    public function companyInfo(Request $request)
    {
        $expectedSecret = config('external_sync.external_sync_secret');
        $providedSecret = $request->input('secret') ?? $request->header('X-Sync-Secret');

        if (!self::secretValide($providedSecret, $expectedSecret)) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
        }

        $company = Company::find($request->comptaflow_company_id);
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise introuvable.'], 404);
        }

        $admin = User::where('company_id', $company->id)->where('role', 'admin')->first();

        return response()->json([
            'success' => true,
            'company' => [
                'id'             => $company->id,
                'nom'            => $company->company_name,
                'rccm'           => $company->rccm,
                'ncc'            => $company->ncc,
                'email'          => $company->email_adresse,
                'telephone'      => $company->phone_number,
                'adresse'        => $company->adresse,
                'regime'         => $company->regime,
                'created_at'     => $company->created_at ? $company->created_at->format('d/m/Y') : null,
                'admin_nom'      => $admin ? ($admin->name . ' ' . $admin->last_name) : null,
                'admin_email'    => $admin ? $admin->email_adresse : null,
                'selflow_status' => $company->selflow_sync_status ?? 'inactive',
            ],
        ]);
    }
}


