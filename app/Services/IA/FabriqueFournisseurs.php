<?php

namespace App\Services\IA;

use App\Services\IA\Fournisseurs\Anthropic;
use App\Services\IA\Fournisseurs\Fournisseur;
use App\Services\IA\Fournisseurs\Gemini;
use App\Services\IA\Fournisseurs\OpenAiCompatible;

/**
 * Choisit le client du fournisseur configuré pour l'entreprise.
 *
 * Les tests remplacent le client par un faux avec simuler().
 */
class FabriqueFournisseurs
{
    private ?Fournisseur $simule = null;

    public function simuler(?Fournisseur $fournisseur): void
    {
        $this->simule = $fournisseur;
    }

    /** @param array{fournisseur:string, modele:string, libelle:string, cle:string} $config */
    public function pour(array $config): Fournisseur
    {
        if ($this->simule) {
            return $this->simule;
        }

        $modele = (string) ($config['modele'] ?? '');
        $cle = (string) ($config['cle'] ?? '');
        $libelle = (string) ($config['libelle'] ?? $modele);

        return match (self::famille((string) ($config['fournisseur'] ?? ''))) {
            'anthropic' => new Anthropic($modele, $cle, $libelle),
            'gemini' => new Gemini($modele, $cle, $libelle),
            'openrouter' => new OpenAiCompatible($modele, $cle, $libelle, 'https://openrouter.ai/api/v1', [
                'HTTP-Referer' => (string) config('app.url'),
                'X-Title' => 'ComptaFlow',
            ], false),
            'mistral' => new OpenAiCompatible($modele, $cle, $libelle, 'https://api.mistral.ai/v1', [], false),
            'deepseek' => new OpenAiCompatible($modele, $cle, $libelle, 'https://api.deepseek.com/v1', [], false),
            'groq' => new OpenAiCompatible($modele, $cle, $libelle, 'https://api.groq.com/openai/v1', [], false),
            default => new OpenAiCompatible($modele, $cle, $libelle),
        };
    }

    public static function famille(string $fournisseur): string
    {
        $f = strtolower(trim($fournisseur));

        return match (true) {
            str_contains($f, 'anthropic') || str_contains($f, 'claude') => 'anthropic',
            str_contains($f, 'gemini') || str_contains($f, 'google') || str_contains($f, 'vertex') => 'gemini',
            str_contains($f, 'openrouter') => 'openrouter',
            str_contains($f, 'mistral') => 'mistral',
            str_contains($f, 'deepseek') => 'deepseek',
            str_contains($f, 'groq') => 'groq',
            default => 'openai',
        };
    }
}
