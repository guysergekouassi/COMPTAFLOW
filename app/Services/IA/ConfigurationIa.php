<?php

namespace App\Services\IA;

use App\Models\AiProviderCredential;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * BOUCHON TEMPORAIRE — à remplacer par l'implémentation de la configuration IA
 * du super administrateur (même classe, mêmes signatures).
 *
 * En attendant : l'IA est active pour toute entreprise dès qu'une clé de
 * fournisseur active existe, sans quota, et la consignation va au journal.
 */
class ConfigurationIa
{
    public static function estActive(int $companyId): bool
    {
        return self::pourEntreprise($companyId) !== null;
    }

    /** @return array{fournisseur:string, modele:string, libelle:string, cle:string}|null */
    public static function pourEntreprise(int $companyId): ?array
    {
        if (!Schema::hasTable('ai_provider_credentials')) {
            return null;
        }
        $c = AiProviderCredential::where('is_active', true)->orderByDesc('updated_at')->first();
        if (!$c) {
            return null;
        }

        return [
            'fournisseur' => (string) $c->provider,
            'modele'      => (string) $c->model,
            'libelle'     => ucfirst((string) $c->provider) . ' · ' . $c->model,
            'cle'         => (string) $c->api_key,
        ];
    }

    /** @param string $usage 'chat' | 'scan' | 'scan_lot' */
    public static function instructions(int $companyId, string $usage): string
    {
        return '';
    }

    public static function quotaRestant(int $companyId): ?array
    {
        return null;
    }

    public static function consigner(int $companyId, ?int $userId, string $usage, array $mesure): void
    {
        Log::info('Consommation IA', ['company_id' => $companyId, 'user_id' => $userId, 'usage' => $usage] + $mesure);
    }
}
