<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ReponseIa;

/**
 * API « messages » d'Anthropic, avec appel d'outils natif.
 */
class Anthropic extends FournisseurHttp
{
    public function converser(string $systeme, array $messages, array $outils = [], array $options = []): ReponseIa
    {
        $corps = [
            'model' => $this->modele,
            'max_tokens' => (int) ($options['max_tokens'] ?? 4096),
            'messages' => $this->messages($messages),
        ];
        if ($systeme !== '') {
            $corps['system'] = $systeme;
        }
        if (isset($options['temperature'])) {
            $corps['temperature'] = (float) $options['temperature'];
        }
        if ($outils) {
            $corps['tools'] = array_map(fn ($o) => [
                'name' => $o['nom'],
                'description' => $o['description'],
                'input_schema' => $o['parametres'],
            ], $outils);
        }

        $json = $this->poster('https://api.anthropic.com/v1/messages', [
            'x-api-key' => $this->cle,
            'anthropic-version' => '2023-06-01',
        ], $corps);

        $texte = '';
        $appels = [];
        foreach ((array) ($json['content'] ?? []) as $bloc) {
            if (($bloc['type'] ?? '') === 'text') {
                $texte .= $bloc['text'];
            } elseif (($bloc['type'] ?? '') === 'tool_use') {
                $appels[] = ['id' => (string) $bloc['id'], 'nom' => (string) $bloc['name'], 'arguments' => self::arguments($bloc['input'] ?? [])];
            }
        }

        return new ReponseIa(
            texte: $texte,
            appels: $appels,
            tokensEntree: (int) data_get($json, 'usage.input_tokens', 0),
            tokensSortie: (int) data_get($json, 'usage.output_tokens', 0),
        );
    }

    private function messages(array $messages): array
    {
        $sortie = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'user') {
                $blocs = [];
                foreach ($m['pieces'] ?? [] as $p) {
                    $source = ['type' => 'base64', 'media_type' => $p['mime'], 'data' => $p['base64']];
                    $blocs[] = str_starts_with($p['mime'], 'image/')
                        ? ['type' => 'image', 'source' => $source]
                        : ['type' => 'document', 'source' => $source];
                }
                $blocs[] = ['type' => 'text', 'text' => (string) ($m['texte'] ?? '') ?: '…'];
                $sortie[] = ['role' => 'user', 'content' => $blocs];
            } elseif ($m['role'] === 'assistant') {
                $blocs = [];
                if (($m['texte'] ?? '') !== '') {
                    $blocs[] = ['type' => 'text', 'text' => $m['texte']];
                }
                foreach ($m['appels'] ?? [] as $a) {
                    $blocs[] = ['type' => 'tool_use', 'id' => $a['id'], 'name' => $a['nom'], 'input' => (object) $a['arguments']];
                }
                $sortie[] = ['role' => 'assistant', 'content' => $blocs ?: [['type' => 'text', 'text' => '…']]];
            } elseif ($m['role'] === 'outil') {
                $bloc = ['type' => 'tool_result', 'tool_use_id' => $m['id'], 'content' => (string) $m['resultat']];
                // Les résultats consécutifs partagent un même message utilisateur.
                $dernier = count($sortie) - 1;
                if ($dernier >= 0 && $sortie[$dernier]['role'] === 'user'
                    && ($sortie[$dernier]['content'][0]['type'] ?? '') === 'tool_result') {
                    $sortie[$dernier]['content'][] = $bloc;
                } else {
                    $sortie[] = ['role' => 'user', 'content' => [$bloc]];
                }
            }
        }

        return $sortie;
    }
}
