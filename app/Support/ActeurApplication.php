<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\DB;

/**
 * L'application (RH Flow, SellFlow, Gestion de sites…) qui écrit dans un
 * dossier par les routes d'intégration.
 *
 * Ces appels n'ont pas d'utilisateur connecté : le journal d'audit s'arrêtait
 * donc en silence, et les écritures envoyées par une application n'y
 * apparaissaient pas. L'acteur est tiré de ce que le middleware
 * `integration.auth` a déjà vérifié (origine, application du registre,
 * dossier lié) — jamais du corps de la requête, et jamais un humain inventé.
 */
final class ActeurApplication
{
    /** Noms d'affichage des liaisons historiques par clé de dossier. */
    private const NOMS = [
        SourceDeversement::SELFLOW          => 'SellFlow',
        SourceDeversement::GESTION_DE_SITES => 'Gestion de sites',
    ];

    private function __construct(
        public readonly string $nom,
        public readonly string $origine,
        public readonly ?int $applicationId,
        public readonly int $companyId,
    ) {}

    /** L'application authentifiée de la requête en cours, ou null hors intégration. */
    public static function courant(): ?self
    {
        if (!app()->bound('request')) {
            return null;
        }

        $attributs = request()->attributes;
        $origine = strtoupper(trim((string) $attributs->get('integration_origine', '')));
        $company = $attributs->get('entreprise_liee');

        // Les deux sont posés ensemble par le middleware, après vérification.
        if ($origine === '' || !$company instanceof Company) {
            return null;
        }

        $applicationId = $attributs->get('integration_application_id');
        $applicationId = $applicationId !== null ? (int) $applicationId : null;

        return new self(
            'Application ' . self::nomDeLApplication($origine, $applicationId),
            $origine,
            $applicationId,
            (int) $company->id,
        );
    }

    /** Ce qui est rangé dans le journal d'audit (payload.acteur). */
    public function pourLeJournal(): array
    {
        return array_filter([
            'type'                       => 'application',
            'nom'                        => $this->nom,
            'origine'                    => $this->origine,
            'integration_application_id' => $this->applicationId,
        ], fn ($v) => $v !== null);
    }

    private static function nomDeLApplication(string $origine, ?int $applicationId): string
    {
        if ($applicationId !== null) {
            // Lu une fois par requête : un déversement crée des centaines de lignes.
            $attributs = request()->attributes;
            if (!$attributs->has('integration_application_nom')) {
                try {
                    $attributs->set('integration_application_nom', SourceDeversement::registrePresent()
                        ? DB::table('integration_applications')->where('id', $applicationId)->value('name')
                        : null);
                } catch (\Throwable $e) {
                    $attributs->set('integration_application_nom', null);
                }
            }
            $nom = trim((string) $attributs->get('integration_application_nom'));
            if ($nom !== '') {
                return $nom;
            }
        }

        return self::NOMS[$origine] ?? str_replace(['-', '_'], ' ', $origine);
    }
}
