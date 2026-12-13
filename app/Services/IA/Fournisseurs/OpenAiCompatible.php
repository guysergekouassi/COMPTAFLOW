<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ReponseIa;

/**
 * API « chat completions » : OpenAI, OpenRouter et les fournisseurs qui
 * reprennent le même format (Mistral, DeepSeek, Groq…).
 */
class OpenAiCompatible extends FournisseurHttp
{
    public function __construct(
        string $modele,
        string $cle,
        string $libelle,
        protected string $urlBase = 'https://api.openai.com/v1',
        protected array $entetesSupplementaires = [],
        protected bool $estOpenAi = true,
    ) {
        parent::__construct($modele, $cle, $libelle);
    }

    public function converser(string $systeme, array $messages, array $outils = [], array $options = []): ReponseIa
    {
        $corps = [
            'model' => $this->modele,
            'messages' => $this->messages($systeme, $messages),
        ];

        $max = (int) ($options['max_tokens'] ?? 4096);
        if ($this->estOpenAi) {
            $corps['max_completion_tokens'] = $max;
        } else {
            $corps['max_tokens'] = $max;
        }
        if (isset($options['temperature']) && !$this->modeleDeRaisonnement()) {
            $corps['temperature'] = (float) $options['temperature'];
        }
        if (!empty($options['json'])) {
            $corps['response_format'] = ['type' => 'json_object'];
        }
        if ($outils) {
            $corps['tools'] = array_map(fn ($o) => [
                'type' => 'function',
                'function' => [
                    'name' => $o['nom'],
                    'description' => $o['description'],
                    'parameters' => $o['parametres'],
                ],
            ], $outils);
        }

        $json = $this->poster(rtrim($this->urlBase, '/') . '/chat/completions', [
            'Authorization' => 'Bearer ' . $this->cle,
        ] + $this->entetesSupplementaires, $corps);

        $message = data_get($json, 'choices.0.message', []);
        $appels = [];
        foreach ((array) ($message['tool_calls'] ?? []) as $appel) {
            $appels[] = [
                'id' => (string) ($appel['id'] ?? uniqid('appel_')),
                'nom' => (string) data_get($appel, 'function.name'),
                'arguments' => self::arguments(data_get($appel, 'function.arguments')),
            ];
        }

        $cout = data_get($json, 'usage.cost');

        return new ReponseIa(
            texte: (string) ($message['content'] ?? ''),
            appels: $appels,
            tokensEntree: (int) data_get($json, 'usage.prompt_tokens', 0),
            tokensSortie: (int) data_get($json, 'usage.completion_tokens', 0),
            cout: is_numeric($cout) ? (float) $cout : null,
        );
    }

    private function modeleDeRaisonnement(): bool
    {
        $m = strtolower($this->modele);
        return $this->estOpenAi && (preg_match('/^o\d/', $m) || str_starts_with($m, 'gpt-5'));
    }

    private function messages(string $systeme, array $messages): array
    {
        $sortie = [];
        if ($systeme !== '') {
            $sortie[] = ['role' => 'system', 'content' => $systeme];
        }

        foreach ($messages as $m) {
            switch ($m['role']) {
                case 'user':
                    $parties = [['type' => 'text', 'text' => (string) ($m['texte'] ?? '')]];
                    foreach ($m['pieces'] ?? [] as $p) {
                        $donnees = 'data:' . $p['mime'] . ';base64,' . $p['base64'];
                        $parties[] = str_starts_with($p['mime'], 'image/')
                            ? ['type' => 'image_url', 'image_url' => ['url' => $donnees]]
                            : ['type' => 'file', 'file' => ['filename' => $p['nom'] ?? 'document.pdf', 'file_data' => $donnees]];
                    }
                    $sortie[] = ['role' => 'user', 'content' => count($parties) === 1 ? $parties[0]['text'] : $parties];
                    break;

                case 'assistant':
                    $msg = ['role' => 'assistant', 'content' => (string) ($m['texte'] ?? '')];
                    if (!empty($m['appels'])) {
                        $msg['tool_calls'] = array_map(fn ($a) => [
                            'id' => $a['id'],
                            'type' => 'function',
                            'function' => ['name' => $a['nom'], 'arguments' => json_encode((object) $a['arguments'], JSON_UNESCAPED_UNICODE)],
                        ], $m['appels']);
                    }
                    $sortie[] = $msg;
                    break;

                case 'outil':
                    $sortie[] = ['role' => 'tool', 'tool_call_id' => $m['id'], 'content' => (string) $m['resultat']];
                    break;
            }
        }

        return $sortie;
    }
}
