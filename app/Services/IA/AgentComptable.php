<?php

namespace App\Services\IA;

use App\Models\Company;
use App\Models\IaConversation;
use App\Models\IaMessage;
use Carbon\Carbon;

/**
 * Conduit un échange avec le modèle configuré pour l'entreprise : envoie le
 * message et l'historique, exécute les outils demandés (lecture immédiate,
 * actions transformées en propositions à valider), consigne la consommation.
 */
class AgentComptable
{
    /** Nombre maximal d'allers-retours avec le modèle pour une question. */
    public const TOURS_MAX = 6;

    /** Messages précédents renvoyés au modèle. */
    public const HISTORIQUE = 20;

    public function __construct(private ConfigurationIa $configuration, private FabriqueFournisseurs $fabrique)
    {
    }

    /**
     * Configuration du fournisseur, après contrôle de l'activation et du quota.
     *
     * @throws ErreurIa
     */
    public function preparer(int $companyId): array
    {
        $config = $this->configuration->estActive($companyId) ? $this->configuration->pourEntreprise($companyId) : null;
        if (!$config || empty($config['cle'])) {
            throw ErreurIa::nonConfiguree();
        }
        $quota = $this->configuration->quotaRestant($companyId);
        if (is_array($quota) && (!empty($quota['atteint']) || (isset($quota['restant']) && (float) $quota['restant'] <= 0))) {
            throw ErreurIa::quota($quota);
        }

        return $config;
    }

    /**
     * Répond à un message dans une conversation persistée.
     *
     * @param array $pieces  documents envoyés au modèle : [['mime','base64','nom'], …]
     * @param string $annexe texte extrait des fichiers (tableurs, CSV) ajouté au message
     * @return array{message: IaMessage, propositions: array}
     *
     * @throws ErreurIa
     */
    public function repondre(IaConversation $conversation, $user, string $texte, array $pieces = [], string $annexe = '', string $consignesSupplementaires = ''): array
    {
        $companyId = (int) $conversation->company_id;
        $config = $this->preparer($companyId);
        $exercice = OutilsComptables::exerciceCourant($companyId);
        $outils = new OutilsComptables($companyId, $user, $exercice, $conversation->id, 'chat');

        $historique = $conversation->messages()->whereIn('role', ['user', 'assistant'])
            ->latest('id')->limit(self::HISTORIQUE)->get()->reverse()
            ->map(fn ($m) => ['role' => $m->role, 'texte' => (string) $m->contenu, 'pieces' => []])
            ->values()->all();

        $nomsPieces = array_values(array_filter(array_map(fn ($p) => $p['nom'] ?? null, $pieces)));
        $conversation->messages()->create([
            'role' => 'user',
            'contenu' => $texte,
            'donnees' => $nomsPieces ? ['fichiers' => $nomsPieces] : null,
        ]);
        if (!$conversation->titre) {
            $conversation->update(['titre' => mb_substr($texte ?: ($nomsPieces[0] ?? 'Conversation'), 0, 80)]);
        } else {
            $conversation->touch();
        }

        $contenu = $texte;
        if ($annexe !== '') {
            $contenu .= "\n\n## Contenu des fichiers joints\n" . $annexe;
        }
        $messages = array_merge($historique, [['role' => 'user', 'texte' => $contenu, 'pieces' => $pieces]]);

        $systeme = $this->systeme($companyId, $conversation->agent, $exercice, $consignesSupplementaires);
        $fournisseur = $this->fabrique->pour($config);

        $debut = microtime(true);
        $mesure = ['tokens_entree' => 0, 'tokens_sortie' => 0, 'cout' => null];
        $outilsUtilises = [];
        $reponseFinale = '';

        try {
            for ($tour = 0; $tour < self::TOURS_MAX; $tour++) {
                $dernier = $tour === self::TOURS_MAX - 1;
                $reponse = $fournisseur->converser($systeme, $messages, $dernier ? [] : $outils->definitions(), ['max_tokens' => 4096, 'temperature' => 0.2]);
                $this->cumuler($mesure, $reponse);

                if (!$reponse->demandeDesOutils()) {
                    $reponseFinale = $reponse->texte;
                    break;
                }

                $messages[] = ['role' => 'assistant', 'texte' => $reponse->texte, 'appels' => $reponse->appels];
                foreach ($reponse->appels as $appel) {
                    $resultat = $outils->executer($appel['nom'], $appel['arguments']);
                    $outilsUtilises[] = $appel['nom'];
                    $messages[] = [
                        'role' => 'outil',
                        'id' => $appel['id'],
                        'nom' => $appel['nom'],
                        'resultat' => json_encode($resultat, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
                    ];
                }
            }
        } catch (ErreurIa $e) {
            $this->consigner($companyId, $user, 'chat', $debut, $mesure, false, $e->getMessage(), $outils);
            $conversation->messages()->create(['role' => 'erreur', 'contenu' => $e->getMessage(), 'donnees' => ['type' => $e->type]]);
            throw $e;
        }

        if (trim($reponseFinale) === '') {
            $reponseFinale = $outils->propositions
                ? 'Voici ma proposition. Vérifiez-la puis cliquez sur « Valider » pour l\'enregistrer.'
                : 'Je n\'ai pas pu formuler de réponse. Reformulez votre demande.';
        }

        $logId = $this->consigner($companyId, $user, 'chat', $debut, $mesure, true, null, $outils);
        foreach ($outils->propositions as $p) {
            $p->update(['ia_log_id' => $logId]);
        }

        $message = $conversation->messages()->create([
            'role' => 'assistant',
            'contenu' => $reponseFinale,
            'donnees' => [
                'propositions' => array_map(fn ($p) => $p->id, $outils->propositions),
                'outils' => array_values(array_unique($outilsUtilises)),
            ],
        ]);

        return ['message' => $message, 'propositions' => $outils->propositions];
    }

    /**
     * Un seul appel, sans outils, avec une réponse JSON (lecture de facture).
     *
     * @return array{donnees: array, mesure: array}
     *
     * @throws ErreurIa
     */
    public function extraireJson(int $companyId, $user, string $usage, string $systeme, string $consigne, array $pieces): array
    {
        $config = $this->preparer($companyId);
        $fournisseur = $this->fabrique->pour($config);
        $debut = microtime(true);
        $mesure = ['tokens_entree' => 0, 'tokens_sortie' => 0, 'cout' => null];

        try {
            $reponse = $fournisseur->converser($systeme, [['role' => 'user', 'texte' => $consigne, 'pieces' => $pieces]], [], ['json' => true, 'max_tokens' => 8000, 'temperature' => 0.1]);
            $this->cumuler($mesure, $reponse);
            $donnees = self::decoderJson($reponse->texte);
            if ($donnees === null) {
                throw ErreurIa::reponseIllisible();
            }
        } catch (ErreurIa $e) {
            $this->consigner($companyId, $user, $usage, $debut, $mesure, false, $e->getMessage());
            throw $e;
        }

        $lignes = count((array) ($donnees['ecriture'] ?? [])) + count((array) ($donnees['reglement'] ?? []));
        $logId = $this->consigner($companyId, $user, $usage, $debut, $mesure + ['lignes_proposees' => $lignes], true, null);

        return ['donnees' => $donnees, 'mesure' => $mesure, 'ia_log_id' => $logId];
    }

    /** Extrait l'objet JSON d'une réponse (tolère un bloc ```json). */
    public static function decoderJson(string $texte): ?array
    {
        $t = trim($texte);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $t, $m)) {
            $t = $m[1];
        } elseif (($a = strpos($t, '{')) !== false && ($b = strrpos($t, '}')) !== false) {
            $t = substr($t, $a, $b - $a + 1);
        }
        $d = json_decode($t, true);

        return is_array($d) ? $d : null;
    }

    public function libelle(int $companyId): ?string
    {
        if (!$this->configuration->estActive($companyId)) {
            return null;
        }
        $c = $this->configuration->pourEntreprise($companyId);

        return $c['libelle'] ?? null;
    }

    private function systeme(int $companyId, ?string $agent, $exercice, string $supplement): string
    {
        $societe = Company::whereKey($companyId)->value('company_name') ?: 'le dossier';
        $periode = $exercice
            ? 'Exercice en cours : ' . ($exercice->intitule ?: '') . ' du ' . Carbon::parse($exercice->date_debut)->format('d/m/Y') . ' au ' . Carbon::parse($exercice->date_fin)->format('d/m/Y') . ($exercice->cloturer ? ' (clôturé)' : '') . '.'
            : "Aucun exercice ouvert n'est sélectionné.";
        $instructions = trim($this->configuration->instructions($companyId, 'chat'));

        $texte = Experts::role($agent ?? '') . "\n\n"
            . "Dossier : {$societe}. {$periode} Date du jour : " . now()->format('d/m/Y') . ".\n"
            . "Référentiel : SYSCOHADA révisé, fiscalité de Côte d'Ivoire, montants en FCFA sauf indication.\n\n"
            . "Règles :\n"
            . "- Réponds en français, de façon claire et concise ; utilise des tableaux Markdown pour les chiffres.\n"
            . "- Pour connaître les chiffres du dossier, appelle les outils de lecture (balance, grand livre, bilan, compte de résultat, TFT) au lieu de supposer.\n"
            . "- N'utilise que les journaux, comptes, tiers et sections du dossier : vérifie-les avec les outils de recherche avant de proposer une écriture.\n"
            . "- Pour enregistrer, modifier ou supprimer une écriture, appelle proposer_ecriture, proposer_modification ou proposer_suppression : l'utilisateur valide lui-même. N'affirme jamais qu'une écriture est enregistrée.\n"
            . "- Chaque pièce est équilibrée ; une ligne de tiers utilise le compte collectif du tiers et son numéro de tiers ; ventile en analytique les comptes en saisie analytique.\n"
            . "- Si une information manque (montant, date, tiers…), demande-la plutôt que de l'inventer.";

        if ($instructions !== '') {
            $texte .= "\n\nConsignes de la plateforme :\n" . $instructions;
        }
        if (trim($supplement) !== '') {
            $texte .= "\n\n" . trim($supplement);
        }

        return $texte;
    }

    private function cumuler(array &$mesure, ReponseIa $r): void
    {
        $mesure['tokens_entree'] += $r->tokensEntree;
        $mesure['tokens_sortie'] += $r->tokensSortie;
        if ($r->cout !== null) {
            $mesure['cout'] = ($mesure['cout'] ?? 0) + $r->cout;
        }
    }

    /** Consigne l'appel ; renvoie l'identifiant du journal quand la configuration le fournit. */
    private function consigner(int $companyId, $user, string $usage, float $debut, array $mesure, bool $succes, ?string $erreur, ?OutilsComptables $outils = null): ?int
    {
        $lignes = $mesure['lignes_proposees'] ?? ($outils ? array_sum(array_map(fn ($p) => (int) $p->lignes_proposees, $outils->propositions)) : 0);

        try {
            $this->configuration->consigner($companyId, $user?->id, $usage, [
                'succes' => $succes,
                'duree_ms' => (int) round((microtime(true) - $debut) * 1000),
                'tokens_entree' => (int) $mesure['tokens_entree'],
                'tokens_sortie' => (int) $mesure['tokens_sortie'],
                'cout' => $mesure['cout'],
                'lignes_proposees' => (int) $lignes,
                'lignes_corrigees' => 0,
                'erreur' => $erreur,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return method_exists($this->configuration, 'dernierIdConsigne') ? $this->configuration::dernierIdConsigne() : null;
    }
}
