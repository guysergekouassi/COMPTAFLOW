<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Contrats de payload API : ce qu'une application envoie à COMPTAFLOW pour y
 * déverser des écritures (et le référentiel qu'elles supposent).
 */
class SuperAdminPayloadController extends Controller
{
    public const CONTRATS = [
        'liaison' => [
            'fichier' => '01_LIAISON_ET_AUTHENTIFICATION.txt',
            'titre' => 'Liaison & authentification',
            'resume' => 'Code NOMAPP:CODE, identifiants API, jeton Bearer et en-têtes anti-rejeu.',
            'icone' => 'fa-key',
            'routes' => ['POST /api/integration/pairing/redeem', 'GET /api/integration/dossiers', 'POST /api/integration/token'],
        ],
        'referentiel' => [
            'fichier' => '02_REFERENTIEL.txt',
            'titre' => 'Référentiel',
            'resume' => 'Plan comptable, codes journaux et tiers, à envoyer avant les écritures.',
            'icone' => 'fa-book',
            'routes' => ['POST /api/external/referentiel/deverser'],
        ],
        'ecritures' => [
            'fichier' => '03_ECRITURES_COMPTABLES.txt',
            'titre' => 'Déverser des écritures',
            'resume' => 'Le payload principal : une opération équilibrée par appel, en mode atomique.',
            'icone' => 'fa-file-invoice-dollar',
            'routes' => ['POST /api/external/ecritures/deverser', 'POST /api/external/ecritures/comptes/propager'],
        ],
        'pieces' => [
            'fichier' => '04_PIECES_JUSTIFICATIVES.txt',
            'titre' => 'Pièces justificatives',
            'resume' => 'Le PDF d’une opération, rattaché à toutes ses lignes.',
            'icone' => 'fa-paperclip',
            'routes' => ['POST /api/external/pieces-justificatives/deverser', 'GET /api/external/pieces-justificatives/{ecritureId}'],
        ],
    ];

    public function index()
    {
        $contrats = [];
        foreach (self::CONTRATS as $cle => $contrat) {
            $chemin = $this->chemin($contrat['fichier']);
            $contrats[$cle] = $contrat + ['contenu' => is_file($chemin) ? (string) file_get_contents($chemin) : null];
        }

        // Les derniers dépôts reconnus à la réception (application + dossier).
        $depots = Schema::hasTable('integration_api_events')
            ? DB::table('integration_api_events as e')
                ->leftJoin('integration_applications as a', 'a.id', '=', 'e.integration_application_id')
                ->leftJoin('companies as c', 'c.id', '=', 'e.company_id')
                ->where('e.event', 'like', 'deposit.%')
                ->orderByDesc('e.id')->limit(8)
                ->get(['e.event', 'e.http_status', 'e.created_at', 'a.name as application', 'c.company_name'])
            : collect();

        return view('superadmin.payloads', compact('contrats', 'depots'));
    }

    public function telecharger(string $type): BinaryFileResponse
    {
        abort_unless(isset(self::CONTRATS[$type]), 404);
        $fichier = self::CONTRATS[$type]['fichier'];
        $chemin = $this->chemin($fichier);
        abort_unless(is_file($chemin), 404);

        return response()->download($chemin, 'COMPTAFLOW_' . $fichier, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function chemin(string $fichier): string
    {
        return base_path('docs/integrations/' . $fichier);
    }
}
