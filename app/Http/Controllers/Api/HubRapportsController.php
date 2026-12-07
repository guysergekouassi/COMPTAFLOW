<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Hub\ContexteRapport;
use App\Services\Hub\ErreurRapport;
use App\Services\Hub\EtatsComptables;
use App\Services\Hub\GrandsLivres;
use App\Services\Hub\PerimetreComptable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Les rapports comptables de ComptaFlow pour le FlowHub (tableau de bord du DG).
 *
 *   GET /api/rapports/{cle}?company_id=…&exercice_id=…&month=…
 *
 * Sécurisé par VerifyHubToken (en-tête X-Hub-Token), comme /api/dashboard/kpis.
 * Contrat : Desktop/Hub-a-envoyer/2026-11-23-rapports/CONTRAT-RAPPORTS.md —
 * des valeurs brutes (francs entiers), que le Hub met en forme et exporte.
 *
 * Mêmes règles que les KPI : exercice demandé, sinon le plus récent non
 * clôturé ; soldes de bilan depuis le dernier report à nouveau ; écritures
 * rejetées exclues, écritures en attente comptées et signalées.
 */
class HubRapportsController extends Controller
{
    public const VERSION = '2026-11-23';

    public const CLES = [
        'balance', 'balance-tiers', 'grand-livre', 'grand-livre-tiers',
        'bilan', 'compte-resultat', 'compte-exploitation', 'flux-tresorerie',
    ];

    public function show(Request $request, string $cle)
    {
        if (!in_array($cle, self::CLES, true)) {
            return response()->json(['status' => 'error', 'message' => "Rapport inconnu : {$cle}."], 404);
        }

        try {
            // Les calculs lourds (grand livre d'un gros dossier) doivent finir avant la coupure du Hub (60 s).
            @set_time_limit(55);

            $ctx = ContexteRapport::depuis($request, new PerimetreComptable());
            $etats = new EtatsComptables();
            $livres = new GrandsLivres();

            $data = match ($cle) {
                'balance'             => $etats->balance($ctx, $request->query('classe')),
                'balance-tiers'       => $etats->balanceTiers($ctx, $request->query('type_tiers')),
                'grand-livre'         => $livres->grandLivre($ctx, $request->query('compte'), $request->query('page')),
                'grand-livre-tiers'   => $livres->grandLivreTiers($ctx, $request->query('type_tiers'), $request->query('tiers'), $request->query('page')),
                'bilan'               => $etats->bilan($ctx),
                'compte-resultat'     => $etats->compteResultat($ctx),
                'compte-exploitation' => $etats->compteExploitation($ctx),
                'flux-tresorerie'     => $etats->fluxTresorerie($ctx),
            };

            return response()->json([
                'status' => 'success',
                'data'   => $data,
                'meta'   => [
                    'version'     => self::VERSION,
                    'genere_le'   => Carbon::now()->toIso8601String(),
                    'company_id'  => $ctx->companyId,
                    'exercice_id' => $ctx->exercice->id ?? null,
                ],
            ]);
        } catch (ErreurRapport $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->statut);
        } catch (\Throwable $e) {
            Log::error("[ComptaFlow Hub rapport {$cle}] " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur lors du calcul du rapport : ' . $e->getMessage(),
            ], 500);
        }
    }
}
