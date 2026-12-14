<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * L'abonnement d'un titulaire : un cabinet, ou une entreprise indépendante.
 *
 * `date_echeance` est le dernier jour couvert : le lendemain, le titulaire est
 * bloqué (et, pour un cabinet, tous ses dossiers). Vide : sans échéance.
 */
class Abonnement extends Model
{
    protected $table = 'abonnements';

    public const TITULAIRE_CABINET = 'cabinet';
    public const TITULAIRE_ENTREPRISE = 'entreprise';

    public const MENSUEL = 'mensuel';
    public const ANNUEL = 'annuel';

    /** Essai gratuit à durée indéterminée : comptes antérieurs aux abonnements. */
    public const ESSAI_INDETERMINE = 'indetermine';
    /** Essai gratuit de l'inscription publique, bloqué à la fin. */
    public const ESSAI_7_JOURS = '7_jours';
    public const DUREE_ESSAI_JOURS = 7;

    public const PERIODICITES = [
        self::MENSUEL => 'Mensuel',
        self::ANNUEL => 'Annuel',
    ];

    /** Seuil de l'alerte « échéance proche ». */
    public const JOURS_ALERTE = 30;

    protected $fillable = [
        'titulaire_type', 'cabinet_id', 'company_id', 'offre_id', 'periodicite', 'essai',
        'prix_mensuel', 'date_debut', 'date_echeance', 'statut',
        'bloque_manuellement', 'motif_blocage', 'bloque_le', 'bloque_par', 'notes',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_echeance' => 'date',
        'bloque_le' => 'datetime',
        'bloque_manuellement' => 'boolean',
        'prix_mensuel' => 'float',
    ];

    public function offre()
    {
        return $this->belongsTo(OffreAbonnement::class, 'offre_id');
    }

    public function cabinet()
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id')->withTrashed();
    }

    public function periodes()
    {
        return $this->hasMany(AbonnementPeriode::class)->orderByDesc('du')->orderByDesc('id');
    }

    public function estEssai(): bool
    {
        return !empty($this->essai);
    }

    public function estEssaiIndetermine(): bool
    {
        return $this->essai === self::ESSAI_INDETERMINE;
    }

    public function libelleOffre(): string
    {
        return match ($this->essai) {
            self::ESSAI_INDETERMINE => 'Essai gratuit — durée indéterminée',
            self::ESSAI_7_JOURS => 'Essai gratuit ' . self::DUREE_ESSAI_JOURS . ' jours',
            default => $this->offre->nom ?? 'Offre supprimée',
        };
    }

    public function estCabinet(): bool
    {
        return $this->titulaire_type === self::TITULAIRE_CABINET;
    }

    public function nomTitulaire(): string
    {
        return $this->estCabinet()
            ? ($this->cabinet->nom ?? 'Cabinet supprimé')
            : ($this->company->company_name ?? 'Entreprise supprimée');
    }

    /** L'échéance est-elle dépassée (aujourd'hui compris dans la période) ? */
    public function estEchu(?Carbon $aujourdhui = null): bool
    {
        $aujourdhui = ($aujourdhui ?? now())->copy()->startOfDay();

        return $this->date_echeance !== null && $this->date_echeance->copy()->startOfDay()->lt($aujourdhui);
    }

    public function estBloque(): bool
    {
        return $this->bloque_manuellement || $this->estEchu();
    }

    /** Jours restants avant l'échéance (négatif : jours de retard). */
    public function joursRestants(): ?int
    {
        if ($this->date_echeance === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->date_echeance->copy()->startOfDay(), false);
    }

    /** Statut lu à l'instant : bloque | echu | proche | actif. */
    public function etat(): string
    {
        if ($this->bloque_manuellement) {
            return 'bloque';
        }
        if ($this->estEchu()) {
            return 'echu';
        }
        if ($this->essai === self::ESSAI_INDETERMINE) {
            return 'essai_indetermine';
        }
        if ($this->essai === self::ESSAI_7_JOURS) {
            return 'essai';
        }
        $jours = $this->joursRestants();
        if ($jours !== null && $jours <= self::JOURS_ALERTE) {
            return 'proche';
        }

        return 'actif';
    }

    public static function libelleEtat(string $etat): string
    {
        return [
            'bloque' => 'Bloqué',
            'echu' => 'Échu',
            'proche' => 'Échéance proche',
            'actif' => 'Actif',
            'aucun' => 'Sans abonnement',
            'essai_indetermine' => 'Essai gratuit — durée indéterminée',
            'essai' => 'Essai gratuit ' . self::DUREE_ESSAI_JOURS . ' jours',
        ][$etat] ?? $etat;
    }

    /** Montant d'une période au tarif actuel de l'offre (ou au tarif retenu). */
    public function montantRenouvellement(): float
    {
        if ($this->estEssai() && !$this->offre) {
            return 0.0;
        }
        $mensuel = $this->offre ? (float) $this->offre->prix_mensuel : (float) $this->prix_mensuel;
        $mois = $this->offre ? $this->offre->moisPour($this->periodicite) : ($this->periodicite === self::ANNUEL ? 12 : 1);

        return round($mensuel * $mois, 2);
    }
}
