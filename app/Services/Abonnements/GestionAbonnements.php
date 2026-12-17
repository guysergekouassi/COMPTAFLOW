<?php

namespace App\Services\Abonnements;

use App\Models\Abonnement;
use App\Models\AbonnementPeriode;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\OffreAbonnement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Les abonnements ComptaFlow, sur le modèle de SELFLOW.
 *
 *  - Activation : première période, à partir d'une date de début.
 *  - Réabonnement : avant l'échéance, la nouvelle période suit l'ancienne.
 *  - Réactivation : après l'échéance (ou un blocage), la période repart
 *    d'aujourd'hui et le blocage manuel est levé.
 *  - Blocage manuel : à tout moment, avec un motif.
 *
 * Qui paie : le CABINET pour tous ses dossiers, ou l'ENTREPRISE INDÉPENDANTE
 * pour elle-même. Un dossier de cabinet ne souscrit jamais : il suit le sort
 * de l'abonnement de son cabinet.
 *
 * Un titulaire sans abonnement (comptes antérieurs aux abonnements) n'est pas
 * bloqué ; il apparaît « Sans abonnement » côté super admin.
 */
class GestionAbonnements
{
    /** Jours tolérés après l'échéance avant le blocage (0 : dès le lendemain). */
    public const JOURS_DE_GRACE = 0;

    private static ?bool $disponible = null;

    /** Les tables existent-elles ? Avant la migration, rien ne bloque. */
    public static function disponible(): bool
    {
        if (self::$disponible === null) {
            try {
                self::$disponible = Schema::hasTable('abonnements')
                    && Schema::hasTable('offres_abonnement')
                    && Schema::hasTable('abonnement_periodes');
            } catch (\Throwable $e) {
                self::$disponible = false;
            }
        }

        return self::$disponible;
    }

    private static ?bool $essaiEnPlace = null;

    /** La colonne `essai` (migration 2026_12_14) est-elle en place ? */
    public static function essaiEnPlace(): bool
    {
        return self::$essaiEnPlace ??= self::disponible() && Schema::hasColumn('abonnements', 'essai');
    }

    /** Pour les tests, qui jouent les migrations après le premier appel. */
    public static function oublierLeSchema(): void
    {
        self::$disponible = null;
        self::$essaiEnPlace = null;
    }

    private function avis(): AvisAbonnement
    {
        return app(AvisAbonnement::class);
    }

    private static function fcfa($montant): string
    {
        return number_format((float) $montant, 0, ',', ' ') . ' F';
    }

    // ─────────────────────────────────────────────────────────────────────
    // Souscription (point d'entrée de la création d'entreprise)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Souscrire l'abonnement d'une entreprise qui vient d'être créée.
     *
     * $data : offre_id (requis), periodicite (mensuel|annuel), date_debut (option).
     * Un dossier rattaché à un cabinet ne souscrit pas : renvoie null.
     */
    public function souscrire(Company $company, array $data): ?Abonnement
    {
        if (!self::disponible() || $company->cabinet_id) {
            return null;
        }

        $offre = $this->offreValide($data['offre_id'] ?? null, OffreAbonnement::CIBLE_ENTREPRISE);

        return $this->activer(Abonnement::TITULAIRE_ENTREPRISE, (int) $company->id, $offre, $data);
    }

    /** Souscrire l'abonnement d'un cabinet (couvre tous ses dossiers). */
    public function souscrireCabinet(Cabinet $cabinet, array $data): ?Abonnement
    {
        if (!self::disponible()) {
            return null;
        }

        $offre = $this->offreValide($data['offre_id'] ?? null, OffreAbonnement::CIBLE_CABINET);

        return $this->activer(Abonnement::TITULAIRE_CABINET, (int) $cabinet->id, $offre, $data);
    }

    /** Règles de validation des champs du partiel « choix_offre ». */
    public static function reglesDeChoix(bool $requis = true): array
    {
        return [
            'offre_id' => [$requis ? 'required' : 'nullable', 'integer'],
            'periodicite' => [$requis ? 'required' : 'nullable', 'in:mensuel,annuel'],
            'date_debut_abonnement' => ['nullable', 'date'],
        ];
    }

    public static function messagesDeChoix(): array
    {
        return [
            'offre_id.required' => "Choisissez l'offre d'abonnement.",
            'periodicite.required' => 'Choisissez un paiement mensuel ou annuel.',
            'periodicite.in' => 'Périodicité inconnue.',
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Actions du super admin
    // ─────────────────────────────────────────────────────────────────────

    /** Première activation d'un titulaire qui n'a pas encore d'abonnement. */
    public function activer(string $type, int $titulaireId, OffreAbonnement $offre, array $data): Abonnement
    {
        $this->verifierCible($type, $offre);
        $periodicite = $this->periodicite($data['periodicite'] ?? null);
        $debut = $this->dateDebut($data['date_debut'] ?? $data['date_debut_abonnement'] ?? null);

        $abonnement = DB::transaction(function () use ($type, $titulaireId, $offre, $periodicite, $debut, $data) {
            $colonne = $type === Abonnement::TITULAIRE_CABINET ? 'cabinet_id' : 'company_id';

            $abonnement = Abonnement::where('titulaire_type', $type)->where($colonne, $titulaireId)->lockForUpdate()->first();
            if ($abonnement && $abonnement->periodes()->exists()) {
                throw ValidationException::withMessages([
                    'offre_id' => 'Ce titulaire a déjà un abonnement : utilisez le réabonnement ou la réactivation.',
                ]);
            }

            $mois = $offre->moisPour($periodicite);
            $echeance = $debut->copy()->addMonthsNoOverflow($mois)->subDay();

            $abonnement ??= new Abonnement(['titulaire_type' => $type, $colonne => $titulaireId]);
            $abonnement->fill([
                'offre_id' => $offre->id,
                'periodicite' => $periodicite,
                'prix_mensuel' => $offre->prix_mensuel,
                'date_debut' => $debut->toDateString(),
                'date_echeance' => $echeance->toDateString(),
                'statut' => 'actif',
                'bloque_manuellement' => false,
                'motif_blocage' => null,
                'bloque_le' => null,
                'bloque_par' => null,
                'notes' => $data['notes'] ?? $abonnement->notes,
            ] + (self::essaiEnPlace() ? ['essai' => null] : []))->save();

            $this->enregistrerPeriode($abonnement, $offre, 'abonnement', $periodicite, $mois, $debut, $echeance, $data['reference'] ?? null);
            $this->alignerLePack($abonnement);

            return $abonnement->fresh(['offre']);
        });

        $this->avis()->informer($abonnement, 'Abonnement activé : offre ' . $offre->nom,
            'Votre abonnement ComptaFlow est actif : offre « ' . $offre->nom . ' », paiement '
            . mb_strtolower(Abonnement::PERIODICITES[$periodicite]) . ' (' . self::fcfa($offre->montantPour($periodicite)) . '), du '
            . $debut->format('d/m/Y') . ' au ' . $abonnement->date_echeance->format('d/m/Y') . '.', 'success');

        return $abonnement;
    }

    /**
     * Basculer un titulaire vers une offre (bascule groupée de la page
     * Abonnements) : un compte en essai ou sans abonnement est activé ; un
     * abonné change d'offre, avec une nouvelle période à partir de la date
     * de début choisie.
     */
    public function basculer(string $type, int $titulaireId, OffreAbonnement $offre, array $data): Abonnement
    {
        $this->verifierCible($type, $offre);
        $colonne = $type === Abonnement::TITULAIRE_CABINET ? 'cabinet_id' : 'company_id';
        $existant = Abonnement::where('titulaire_type', $type)->where($colonne, $titulaireId)->first();

        if (!$existant || $existant->periodes()->doesntExist()) {
            return $this->activer($type, $titulaireId, $offre, $data);
        }

        $periodicite = $this->periodicite($data['periodicite'] ?? $existant->periodicite);
        $debut = $this->dateDebut($data['date_debut'] ?? null);
        $mois = $offre->moisPour($periodicite);
        $echeance = $debut->copy()->addMonthsNoOverflow($mois)->subDay();
        $ancienne = $existant->libelleOffre();

        $abonnement = DB::transaction(function () use ($existant, $offre, $periodicite, $debut, $mois, $echeance, $data) {
            $existant->fill([
                'offre_id' => $offre->id,
                'periodicite' => $periodicite,
                'prix_mensuel' => $offre->prix_mensuel,
                'date_echeance' => $echeance->toDateString(),
                'statut' => 'actif',
                'bloque_manuellement' => false,
                'motif_blocage' => null,
                'bloque_le' => null,
                'bloque_par' => null,
            ] + (self::essaiEnPlace() ? ['essai' => null] : []))->save();

            $this->enregistrerPeriode($existant, $offre, 'reabonnement', $periodicite, $mois, $debut, $echeance, $data['reference'] ?? null);
            $this->alignerLePack($existant);

            return $existant->fresh(['offre']);
        });

        $this->avis()->informer($abonnement, 'Changement d\'offre : ' . $offre->nom,
            'Votre abonnement passe de « ' . $ancienne . ' » à « ' . $offre->nom . ' », paiement '
            . mb_strtolower(Abonnement::PERIODICITES[$periodicite]) . ' (' . self::fcfa($offre->montantPour($periodicite)) . '), du '
            . $debut->format('d/m/Y') . ' au ' . $echeance->format('d/m/Y') . '.', 'info');

        return $abonnement;
    }

    /** Essai gratuit de 7 jours (inscription depuis la page publique). */
    public function demarrerEssai(string $type, int $titulaireId, int $jours = Abonnement::DUREE_ESSAI_JOURS): ?Abonnement
    {
        if (!self::essaiEnPlace()) {
            return null;
        }
        $colonne = $type === Abonnement::TITULAIRE_CABINET ? 'cabinet_id' : 'company_id';
        if (Abonnement::where('titulaire_type', $type)->where($colonne, $titulaireId)->exists()) {
            return null;
        }

        return Abonnement::create([
            'titulaire_type' => $type,
            $colonne => $titulaireId,
            'offre_id' => null,
            'periodicite' => Abonnement::MENSUEL,
            'essai' => Abonnement::ESSAI_7_JOURS,
            'prix_mensuel' => 0,
            'date_debut' => now()->toDateString(),
            'date_echeance' => now()->addDays($jours - 1)->toDateString(),
            'statut' => 'actif',
            'notes' => 'Essai gratuit de ' . $jours . ' jours ouvert à l\'inscription.',
        ]);
    }

    /** Essai gratuit à durée indéterminée (comptes existants sans abonnement). */
    public function mettreEnEssaiIndetermine(string $type, int $titulaireId): ?Abonnement
    {
        if (!self::essaiEnPlace()) {
            return null;
        }
        $colonne = $type === Abonnement::TITULAIRE_CABINET ? 'cabinet_id' : 'company_id';

        return Abonnement::firstOrCreate(
            ['titulaire_type' => $type, $colonne => $titulaireId],
            ['offre_id' => null, 'periodicite' => Abonnement::MENSUEL, 'essai' => Abonnement::ESSAI_INDETERMINE,
             'prix_mensuel' => 0, 'date_debut' => now()->toDateString(), 'date_echeance' => null, 'statut' => 'actif']
        );
    }

    /**
     * Réabonnement (avant l'échéance) ou réactivation (après, ou bloqué).
     * L'offre et la périodicité peuvent changer à cette occasion.
     */
    public function renouveler(Abonnement $abonnement, array $data): Abonnement
    {
        // Un essai (sans période réglée) se convertit : c'est une activation.
        if ($abonnement->periodes()->doesntExist()) {
            $type = $abonnement->titulaire_type;
            $offre = $this->offreValide($data['offre_id'] ?? null, $type);

            return $this->activer($type, (int) ($abonnement->cabinet_id ?: $abonnement->company_id), $offre, $data);
        }

        $offre = isset($data['offre_id']) && $data['offre_id']
            ? $this->offreValide($data['offre_id'], $abonnement->titulaire_type)
            : ($abonnement->offre ?? throw ValidationException::withMessages(['offre_id' => "Choisissez l'offre."]));
        $periodicite = $this->periodicite($data['periodicite'] ?? $abonnement->periodicite);

        $resultat = DB::transaction(function () use ($abonnement, $offre, $periodicite, $data) {
            $abonnement = Abonnement::whereKey($abonnement->id)->lockForUpdate()->firstOrFail();

            // En cours et non bloqué : réabonnement, la période suit l'échéance.
            // Échu ou bloqué : réactivation, la période repart d'aujourd'hui.
            $enCours = !$abonnement->estBloque() && $abonnement->date_echeance !== null;
            $nature = $enCours ? 'reabonnement' : 'reactivation';
            $debut = $enCours
                ? $abonnement->date_echeance->copy()->addDay()->startOfDay()
                : now()->startOfDay();

            $mois = $offre->moisPour($periodicite);
            $echeance = $debut->copy()->addMonthsNoOverflow($mois)->subDay();

            $abonnement->fill([
                'offre_id' => $offre->id,
                'periodicite' => $periodicite,
                'prix_mensuel' => $offre->prix_mensuel,
                'date_echeance' => $echeance->toDateString(),
                'statut' => 'actif',
                'bloque_manuellement' => false,
                'motif_blocage' => null,
                'bloque_le' => null,
                'bloque_par' => null,
            ])->save();

            $this->enregistrerPeriode($abonnement, $offre, $nature, $periodicite, $mois, $debut, $echeance, $data['reference'] ?? null);
            $this->alignerLePack($abonnement);

            return [$abonnement->fresh(['offre']), $nature, $debut];
        });
        [$abonnement, $nature, $debut] = $resultat;

        $this->avis()->informer($abonnement,
            ($nature === 'reactivation' ? 'Abonnement réactivé' : 'Réabonnement enregistré') . ' : offre ' . $offre->nom,
            ($nature === 'reactivation' ? 'Votre accès est rouvert. ' : 'Votre abonnement est prolongé. ')
            . 'Offre « ' . $offre->nom . ' », paiement ' . mb_strtolower(Abonnement::PERIODICITES[$periodicite])
            . ' (' . self::fcfa($offre->montantPour($periodicite)) . '), du ' . $debut->format('d/m/Y')
            . ' au ' . $abonnement->date_echeance->format('d/m/Y') . '.', 'success');

        return $abonnement;
    }

    public function bloquer(Abonnement $abonnement, string $motif): Abonnement
    {
        $abonnement->forceFill([
            'bloque_manuellement' => true,
            'motif_blocage' => trim($motif) ?: 'Blocage manuel par DC-KNOWING',
            'bloque_le' => now(),
            'bloque_par' => Auth::id(),
        ])->save();

        $this->avis()->informer($abonnement, 'Accès suspendu',
            'L\'accès à ComptaFlow ' . ($abonnement->estCabinet() ? 'de votre cabinet et de tous ses dossiers ' : '')
            . 'est suspendu. Motif : ' . $abonnement->motif_blocage . '. Contactez DC-KNOWING pour le rétablir.', 'error');

        return $abonnement;
    }

    /** Lever un blocage manuel ; une échéance dépassée reste bloquante. */
    public function debloquer(Abonnement $abonnement): Abonnement
    {
        $abonnement->forceFill([
            'bloque_manuellement' => false,
            'motif_blocage' => null,
            'bloque_le' => null,
            'bloque_par' => null,
            'statut' => $abonnement->estEchu() ? 'echu' : 'actif',
        ])->save();

        $this->avis()->informer($abonnement, 'Blocage levé',
            $abonnement->estEchu()
                ? 'Le blocage manuel est levé, mais votre abonnement est arrivé à échéance : renouvelez-le pour rouvrir l\'accès.'
                : 'Le blocage de votre abonnement est levé : l\'accès à ComptaFlow est rouvert.', $abonnement->estEchu() ? 'warning' : 'success');

        return $abonnement;
    }

    /** Seuils de l'avertissement d'échéance (jours restants). */
    public const SEUILS_AVIS = [15, 7, 3, 1];

    /**
     * Tâche planifiée : prévenir les clients dont l'échéance tombe dans 15,
     * 7, 3 ou 1 jour(s). Un seul avis par seuil (la tâche passe chaque jour).
     */
    public function avertirEcheancesProches(): int
    {
        if (!self::disponible()) {
            return 0;
        }

        $n = 0;
        $aujourdhui = now()->startOfDay();
        foreach (Abonnement::with('offre')->where('bloque_manuellement', false)->whereNotNull('date_echeance')->get() as $a) {
            $jours = (int) $aujourdhui->diffInDays($a->date_echeance->copy()->startOfDay(), false);
            if (!in_array($jours, self::SEUILS_AVIS, true)) {
                continue;
            }
            $essai = $a->essai === Abonnement::ESSAI_7_JOURS;
            $this->avis()->informer($a,
                ($essai ? 'Fin de l\'essai gratuit' : 'Échéance proche') . ' : ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ' restant' . ($jours > 1 ? 's' : ''),
                ($essai
                    ? 'Votre essai gratuit se termine le ' . $a->date_echeance->format('d/m/Y') . '. Choisissez une offre pour continuer à travailler sans interruption.'
                    : 'Votre abonnement (' . $a->libelleOffre() . ') arrive à échéance le ' . $a->date_echeance->format('d/m/Y')
                        . '. Renouvelez-le auprès de DC-KNOWING pour éviter la coupure de l\'accès.'),
                $jours <= 3 ? 'error' : 'warning');
            $n++;
        }

        return $n;
    }

    /** Prévenir les abonnés d'une offre dont le prix vient de changer. */
    public function avertirChangementDePrix(OffreAbonnement $offre, float $ancienPrix): int
    {
        if (!self::disponible() || round($ancienPrix, 2) === round((float) $offre->prix_mensuel, 2)) {
            return 0;
        }
        $n = 0;
        foreach (Abonnement::where('offre_id', $offre->id)->get() as $a) {
            $this->avis()->informer($a, 'Nouveau tarif de l\'offre ' . $offre->nom,
                'Le prix de l\'offre « ' . $offre->nom . ' » passe de ' . self::fcfa($ancienPrix) . ' à '
                . self::fcfa($offre->prix_mensuel) . ' par mois (' . self::fcfa($offre->prix_annuel) . ' par an). '
                . 'Il s\'appliquera à votre prochain réabonnement ; la période en cours ne change pas.', 'info');
            $n++;
        }

        return $n;
    }

    /** Tâche planifiée : passer à « échu » les abonnements dont l'échéance est dépassée. */
    public function marquerLesEchus(?Carbon $aujourdhui = null): int
    {
        if (!self::disponible()) {
            return 0;
        }

        $limite = ($aujourdhui ?? now())->copy()->startOfDay()->subDays(self::JOURS_DE_GRACE);

        return Abonnement::where('statut', 'actif')
            ->whereNotNull('date_echeance')
            ->whereDate('date_echeance', '<', $limite->toDateString())
            ->update(['statut' => 'echu', 'updated_at' => now()]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Blocage côté entreprise
    // ─────────────────────────────────────────────────────────────────────

    /** L'abonnement qui couvre ce dossier : celui du cabinet, ou le sien. */
    public function abonnementDe(Company $company): ?Abonnement
    {
        if (!self::disponible()) {
            return null;
        }

        return $company->cabinet_id
            ? Abonnement::where('titulaire_type', Abonnement::TITULAIRE_CABINET)->where('cabinet_id', $company->cabinet_id)->first()
            : Abonnement::where('titulaire_type', Abonnement::TITULAIRE_ENTREPRISE)->where('company_id', $company->id)->first();
    }

    /**
     * Ce dossier est-il coupé ? null s'il ne l'est pas ; sinon ce que la page
     * « Abonnement échu » doit dire, et à qui s'adresser.
     */
    public function blocagePourDossier(?Company $company, ?User $user = null): ?array
    {
        if (!$company) {
            return null;
        }

        $abonnement = $this->abonnementDe($company);
        if (!$abonnement || !$this->estCoupe($abonnement)) {
            return null;
        }

        if ($company->cabinet_id) {
            $cabinet = Cabinet::find($company->cabinet_id);
            $membre = $user && $cabinet && ($cabinet->estGerant($user)
                || DB::table('cabinet_user')->where('cabinet_id', $cabinet->id)->where('user_id', $user->id)->exists());

            return $this->message($abonnement, $membre ? 'cabinet_membre' : 'cabinet_client', $cabinet, $company);
        }

        return $this->message($abonnement, 'entreprise', null, $company);
    }

    /** L'espace cabinet (« Mon espace ») d'un membre dont le cabinet est échu. */
    public function blocagePourEspaceCabinet(User $user): ?array
    {
        if (!self::disponible()) {
            return null;
        }

        $cabinet = $user->cabinetGere
            ?? $user->cabinets()->orderBy('cabinets.id')->first();
        if (!$cabinet) {
            return null;
        }

        $abonnement = Abonnement::where('titulaire_type', Abonnement::TITULAIRE_CABINET)->where('cabinet_id', $cabinet->id)->first();
        if (!$abonnement || !$this->estCoupe($abonnement)) {
            return null;
        }

        return $this->message($abonnement, 'cabinet_membre', $cabinet, null);
    }

    public function estCoupe(Abonnement $abonnement): bool
    {
        if ($abonnement->bloque_manuellement) {
            return true;
        }
        if ($abonnement->date_echeance === null) {
            return false;
        }

        return $abonnement->date_echeance->copy()->startOfDay()->addDays(self::JOURS_DE_GRACE)
            ->lt(now()->startOfDay());
    }

    private function message(Abonnement $abonnement, string $cas, ?Cabinet $cabinet, ?Company $company): array
    {
        $echeance = $abonnement->date_echeance?->format('d/m/Y');
        $manuel = (bool) $abonnement->bloque_manuellement;
        $nomCabinet = $cabinet->nom ?? 'votre cabinet';

        $gerant = $cabinet?->gerant;
        $contactCabinet = $gerant
            ? trim($gerant->name . ' ' . $gerant->last_name) . ($gerant->email_adresse ? ' · ' . $gerant->email_adresse : '')
            : null;

        // Essai gratuit de 7 jours terminé : on invite à choisir une offre.
        if ($abonnement->essai === Abonnement::ESSAI_7_JOURS && !$manuel) {
            return [
                'titre' => 'Essai gratuit terminé — choisissez une offre',
                'message' => 'Votre essai gratuit de ' . Abonnement::DUREE_ESSAI_JOURS . ' jours'
                    . ($echeance ? ' s\'est terminé le ' . $echeance : ' est terminé') . '. Vos données sont conservées : '
                    . 'choisissez une offre ComptaFlow et contactez DC-KNOWING pour l\'activer.'
                    . ($cas === 'cabinet_client' ? ' Votre cabinet ' . $nomCabinet . ' s\'en charge pour votre dossier.' : ''),
                'contact_titre' => $cas === 'cabinet_client' ? 'Votre interlocuteur' : 'Contactez DC-KNOWING',
                'contact' => $cas === 'cabinet_client' ? $nomCabinet . ($contactCabinet ? ' — ' . $contactCabinet : '') : self::CONTACT_DC_KNOWING,
                'echeance' => $echeance,
                'motif' => null,
                'autres_dossiers' => $cas !== 'cabinet_membre',
                'voir_offres' => true,
            ];
        }

        return match ($cas) {
            'cabinet_client' => [
                'titre' => 'Abonnement échu — contactez votre cabinet',
                'message' => 'L\'abonnement de « ' . $nomCabinet . ' », le cabinet qui tient la comptabilité de '
                    . ($company->company_name ?? 'votre entreprise') . ', '
                    . ($manuel ? 'est suspendu.' : 'est arrivé à échéance' . ($echeance ? ' le ' . $echeance : '') . '.')
                    . ' Vos données sont conservées : l\'accès revient dès que le cabinet renouvelle son abonnement.',
                'contact_titre' => 'Votre interlocuteur',
                'contact' => $nomCabinet . ($contactCabinet ? ' — ' . $contactCabinet : ''),
                'echeance' => $echeance,
                'motif' => $manuel ? $abonnement->motif_blocage : null,
                'autres_dossiers' => true,
            ],
            'cabinet_membre' => [
                'titre' => 'Abonnement du cabinet échu',
                'message' => 'L\'abonnement de « ' . $nomCabinet . ' » '
                    . ($manuel ? 'est suspendu' : 'est arrivé à échéance' . ($echeance ? ' le ' . $echeance : ''))
                    . ' : l\'accès à tous les dossiers du cabinet est coupé. Vos données sont conservées ; '
                    . 'le gérant du cabinet renouvelle l\'abonnement auprès de DC-KNOWING pour rouvrir l\'accès.',
                'contact_titre' => 'Contactez DC-KNOWING',
                'contact' => self::CONTACT_DC_KNOWING,
                'echeance' => $echeance,
                'motif' => $manuel ? $abonnement->motif_blocage : null,
                'autres_dossiers' => false,
            ],
            default => [
                'titre' => 'Abonnement échu',
                'message' => 'L\'abonnement de ' . ($company->company_name ?? 'votre entreprise') . ' '
                    . ($manuel ? 'est suspendu.' : 'est arrivé à échéance' . ($echeance ? ' le ' . $echeance : '') . '.')
                    . ' Vos données sont conservées : renouvelez votre abonnement auprès de DC-KNOWING pour rouvrir l\'accès.',
                'contact_titre' => 'Contactez DC-KNOWING',
                'contact' => self::CONTACT_DC_KNOWING,
                'echeance' => $echeance,
                'motif' => $manuel ? $abonnement->motif_blocage : null,
                'autres_dossiers' => true,
            ],
        };
    }

    /** À partir de combien de jours restants le bandeau d'échéance s'affiche. */
    public const JOURS_BANDEAU = 15;

    /**
     * Bandeau d'information affiché en haut des pages du client : essai
     * gratuit, ou échéance proche (15 jours ; plus visible à 7 et à 3 jours).
     * null : rien à afficher.
     *
     * @return array{niveau: string, texte: string, jours: ?int, fermable: bool}|null
     */
    public function bandeau(?User $user, ?Company $company, bool $espaceCabinet = false): ?array
    {
        if (!$user || $user->isSuperAdmin() || session()->has('original_super_admin_id') || !self::disponible()) {
            return null;
        }

        $abonnement = null;
        $cabinet = null;
        if ($espaceCabinet || !$company) {
            $cabinet = $user->cabinetGere ?? $user->cabinets()->orderBy('cabinets.id')->first();
            $abonnement = $cabinet
                ? Abonnement::with('offre')->where('titulaire_type', Abonnement::TITULAIRE_CABINET)->where('cabinet_id', $cabinet->id)->first()
                : null;
        } else {
            $abonnement = $this->abonnementDe($company);
            $cabinet = $company->cabinet_id ? Cabinet::find($company->cabinet_id) : null;
        }
        if (!$abonnement || $this->estCoupe($abonnement)) {
            return null;
        }

        $qui = $abonnement->estCabinet() ? 'Le cabinet ' . ($cabinet->nom ?? '') . ' est' : 'Vous êtes';

        if ($abonnement->estEssaiIndetermine()) {
            return [
                'niveau' => 'essai',
                'texte' => $abonnement->estCabinet()
                    ? $qui . ' actuellement sur un plan gratuit à durée indéterminée (essai gratuit).'
                    : 'Vous êtes actuellement sur un plan gratuit à durée indéterminée (essai gratuit).',
                'jours' => null,
                'fermable' => true,
            ];
        }

        $jours = $abonnement->joursRestants();
        if ($jours === null || $jours > self::JOURS_BANDEAU) {
            return null;
        }
        $niveau = $jours <= 3 ? 'urgent' : ($jours <= 7 ? 'alerte' : 'info');
        $quand = $jours === 0 ? 'aujourd\'hui' : 'dans ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ' (le ' . $abonnement->date_echeance->format('d/m/Y') . ')';
        $contact = $abonnement->estCabinet() && $company && !$espaceCabinet && !($cabinet && ($cabinet->estGerant($user)
                || DB::table('cabinet_user')->where('cabinet_id', $cabinet->id)->where('user_id', $user->id)->exists()))
            ? 'contactez votre cabinet'
            : 'contactez DC-KNOWING';

        $texte = $abonnement->essai === Abonnement::ESSAI_7_JOURS
            ? 'Essai gratuit : il se termine ' . $quand . '. Choisissez une offre pour continuer sans interruption (' . $contact . ').'
            : 'Votre abonnement' . ($abonnement->estCabinet() ? ' du cabinet' : '') . ' (' . $abonnement->libelleOffre() . ') arrive à échéance '
                . $quand . '. Pour éviter la coupure de l\'accès, ' . $contact . '.';

        return ['niveau' => $niveau, 'texte' => $texte, 'jours' => $jours, 'fermable' => $niveau === 'info'];
    }

    public const CONTACT_DC_KNOWING = 'Support DC-KNOWING · it.dcknowing@gmail.com';

    // ─────────────────────────────────────────────────────────────────────
    // Indicateurs
    // ─────────────────────────────────────────────────────────────────────

    public function indicateurs(): array
    {
        $vide = [
            'actifs' => 0, 'mois_prochain' => 0, 'mois_prochain_montant' => 0.0,
            'sous_30_jours' => 0, 'echus_bloques' => 0,
            'attendu_reabonnements' => 0.0, 'attendu_abonnements' => 0.0, 'attendu_reactivations' => 0.0,
            'encaisse_abonnements' => 0.0, 'encaisse_reabonnements' => 0.0,
            'essais_indetermines' => 0, 'essais_7_jours' => 0,
        ];
        if (!self::disponible()) {
            return $vide;
        }

        $aujourdhui = now()->startOfDay();
        $debutMoisProchain = $aujourdhui->copy()->addMonthNoOverflow()->startOfMonth();
        $finMoisProchain = $debutMoisProchain->copy()->endOfMonth();
        $dans30 = $aujourdhui->copy()->addDays(Abonnement::JOURS_ALERTE);

        $tous = Abonnement::with('offre')->get();
        $k = $vide;

        foreach ($tous as $a) {
            $coupe = $a->bloque_manuellement || $a->estEchu();
            if ($coupe) {
                $k['echus_bloques']++;
                // Échus depuis moins de trois mois : réactivation possible.
                if ($a->date_echeance && $a->date_echeance->gte($aujourdhui->copy()->subMonths(3))) {
                    $k['attendu_reactivations'] += $a->montantRenouvellement();
                }
                continue;
            }

            if ($a->estEssai()) {
                $k[$a->estEssaiIndetermine() ? 'essais_indetermines' : 'essais_7_jours']++;
                continue;
            }

            $k['actifs']++;
            if ($a->date_echeance === null) {
                continue;
            }
            if ($a->date_echeance->betweenIncluded($aujourdhui, $dans30)) {
                $k['sous_30_jours']++;
            }
            // Échéance le mois prochain : le réabonnement est attendu à cette date.
            if ($a->date_echeance->betweenIncluded($debutMoisProchain, $finMoisProchain)) {
                $k['mois_prochain']++;
                $k['mois_prochain_montant'] += $a->montantRenouvellement();
                $k['attendu_reabonnements'] += $a->montantRenouvellement();
            }
        }

        // Abonnements qui démarrent le mois prochain (date de début future).
        $k['attendu_abonnements'] = (float) AbonnementPeriode::where('nature', 'abonnement')
            ->whereBetween('du', [$debutMoisProchain->toDateString(), $finMoisProchain->toDateString()])
            ->sum('montant');

        $debutMois = $aujourdhui->copy()->startOfMonth();
        $periodesDuMois = AbonnementPeriode::whereBetween('created_at', [$debutMois, $aujourdhui->copy()->endOfMonth()])->get();
        $k['encaisse_abonnements'] = (float) $periodesDuMois->where('nature', 'abonnement')->sum('montant');
        $k['encaisse_reabonnements'] = (float) $periodesDuMois->whereIn('nature', ['reabonnement', 'reactivation'])->sum('montant');

        return $k;
    }

    // ─────────────────────────────────────────────────────────────────────

    public function offreValide($offreId, string $cible): OffreAbonnement
    {
        $offre = $offreId ? OffreAbonnement::find((int) $offreId) : null;

        if (!$offre || !$offre->actif) {
            throw ValidationException::withMessages(['offre_id' => "Cette offre n'existe pas ou n'est plus proposée."]);
        }
        if ($offre->cible !== $cible) {
            throw ValidationException::withMessages([
                'offre_id' => $cible === OffreAbonnement::CIBLE_CABINET
                    ? 'Un cabinet souscrit une offre cabinet.'
                    : 'Une entreprise indépendante souscrit une offre entreprise.',
            ]);
        }

        return $offre;
    }

    private function verifierCible(string $type, OffreAbonnement $offre): void
    {
        if ($offre->cible !== $type) {
            throw ValidationException::withMessages([
                'offre_id' => $type === Abonnement::TITULAIRE_CABINET
                    ? 'Un cabinet souscrit une offre cabinet.'
                    : 'Une entreprise indépendante souscrit une offre entreprise.',
            ]);
        }
    }

    private function periodicite(?string $valeur): string
    {
        return $valeur === Abonnement::ANNUEL ? Abonnement::ANNUEL : Abonnement::MENSUEL;
    }

    private function dateDebut($valeur): Carbon
    {
        try {
            return $valeur ? Carbon::parse($valeur)->startOfDay() : now()->startOfDay();
        } catch (\Throwable $e) {
            return now()->startOfDay();
        }
    }

    private function enregistrerPeriode(Abonnement $abonnement, OffreAbonnement $offre, string $nature, string $periodicite, int $mois, Carbon $du, Carbon $au, ?string $reference): void
    {
        AbonnementPeriode::create([
            'abonnement_id' => $abonnement->id,
            'offre_id' => $offre->id,
            'nature' => $nature,
            'periodicite' => $periodicite,
            'mois' => $mois,
            'montant' => round((float) $offre->prix_mensuel * $mois, 2),
            'du' => $du->toDateString(),
            'au' => $au->toDateString(),
            'enregistre_par' => Auth::id(),
            'reference' => $reference,
        ]);
    }

    /**
     * Le pack du compte suit l'abonnement : un cabinet abonné garde la
     * création de dossiers ; une entreprise indépendante est sur le Pack
     * Entreprise. On ne retire jamais la capacité multi-dossiers à un compte
     * qui en gère plusieurs.
     */
    private function alignerLePack(Abonnement $abonnement): void
    {
        if ($abonnement->estCabinet()) {
            $gerant = Cabinet::find($abonnement->cabinet_id)?->gerant;
            if ($gerant && !$gerant->isSuperAdmin() && $gerant->pack !== 'cabinet') {
                $gerant->forceFill(['pack' => 'cabinet'])->save();
            }

            return;
        }

        Company::whereKey($abonnement->company_id)->update(['pack' => 'entreprise']);
    }
}
