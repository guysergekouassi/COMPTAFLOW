<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ReponseIa;

/**
 * API generateContent de Google Gemini, avec déclaration de fonctions.
 */
class Gemini extends FournisseurHttp
{
    public function converser(string $systeme, array $messages, array $outils = [], array $options = []): ReponseIa
    {
        $config = ['maxOutputTokens' => (int) ($options['max_tokens'] ?? 4096)];
        if (isset($options['temperature'])) {
            $config['temperature'] = (float) $options['temperature'];
        }
        if (!empty($options['json']) && !$outils) {
            $config['responseMimeType'] = 'application/json';
        }

        $corps = ['contents' => $this->contenus($messages), 'generationConfig' => $config];
        if ($systeme !== '') {
            $corps['systemInstruction'] = ['parts' => [['text' => $systeme]]];
        }
        if ($outils) {
            $corps['tools'] = [['functionDeclarations' => array_map(fn ($o) => [
                'name' => $o['nom'],
                'description' => $o['description'],
                'parameters' => self::schemaCompatible($o['parametres']),
            ], $outils)]];
        }

        $modele = rawurlencode($this->modele);
        $json = $this->poster(
            "https://generativelanguage.googleapis.com/v1beta/models/{$modele}:generateContent",
            ['x-goog-api-key' => $this->cle],
            $corps
        );

        $texte = '';
        $appels = [];
        foreach ((array) data_get($json, 'candidates.0.content.parts', []) as $i => $partie) {
            if (isset($partie['text']) && empty($partie['thought'])) {
                $texte .= $partie['text'];
            }
            if (isset($partie['functionCall'])) {
                $appels[] = [
                    'id' => 'appel_' . $i . '_' . substr(md5((string) microtime(true)), 0, 6),
                    'nom' => (string) $partie['functionCall']['name'],
                    'arguments' => self::arguments($partie['functionCall']['args'] ?? []),
                    'signature' => $partie['thoughtSignature'] ?? null,
                ];
            }
        }

        return new ReponseIa(
            texte: $texte,
            appels: $appels,
            tokensEntree: (int) data_get($json, 'usageMetadata.promptTokenCount', 0),
            tokensSortie: (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0) + (int) data_get($json, 'usageMetadata.thoughtsTokenCount', 0),
        );
    }

    private function contenus(array $messages): array
    {
        $sortie = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'user') {
                $parties = [['text' => (string) ($m['texte'] ?? '') ?: '…']];
                foreach ($m['pieces'] ?? [] as $p) {
                    $parties[] = ['inlineData' => ['mimeType' => $p['mime'], 'data' => $p['base64']]];
                }
                $sortie[] = ['role' => 'user', 'parts' => $parties];
            } elseif ($m['role'] === 'assistant') {
                $parties = [];
                if (($m['texte'] ?? '') !== '') {
                    $parties[] = ['text' => $m['texte']];
                }
                foreach ($m['appels'] ?? [] as $a) {
                    $partie = ['functionCall' => ['name' => $a['nom'], 'args' => (object) $a['arguments']]];
                    if (!empty($a['signature'])) {
                        $partie['thoughtSignature'] = $a['signature'];
                    }
                    $parties[] = $partie;
                }
                $sortie[] = ['role' => 'model', 'parts' => $parties ?: [['text' => '…']]];
            } elseif ($m['role'] === 'outil') {
                $resultat = json_decode((string) $m['resultat'], true);
                $partie = ['functionResponse' => ['name' => $m['nom'], 'response' => ['resultat' => $resultat ?? (string) $m['resultat']]]];
                $dernier = count($sortie) - 1;
                if ($dernier >= 0 && $sortie[$dernier]['role'] === 'user' && isset($sortie[$dernier]['parts'][0]['functionResponse'])) {
                    $sortie[$dernier]['parts'][] = $partie;
                } else {
                    $sortie[] = ['role' => 'user', 'parts' => [$partie]];
                }
            }
        }

        return $sortie;
    }

    /** Gemini n'accepte qu'un sous-ensemble d'OpenAPI : on retire ce qu'il refuse. */
    public static function schemaCompatible(array $schema): array
    {
        unset($schema['additionalProperties'], $schema['$schema'], $schema['default']);
        if (isset($schema['properties']) && is_array($schema['properties'])) {
            foreach ($schema['properties'] as $k => $p) {
                $schema['properties'][$k] = self::schemaCompatible($p);
            }
            if ($schema['properties'] === []) {
                unset($schema['properties']);
            }
        }
        if (isset($schema['items']) && is_array($schema['items'])) {
            $schema['items'] = self::schemaCompatible($schema['items']);
        }
        return $schema;
    }
}
