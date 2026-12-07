<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\SourceDeversement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExternalGestionSitesController extends Controller
{
    private function secretValide(Request $request): bool
    {
        $attendu = config('external_sync.external_sync_secret');
        $fourni = $request->input('secret') ?? $request->header('X-Sync-Secret');

        return is_string($attendu) && $attendu !== ''
            && is_string($fourni) && $fourni !== ''
            && hash_equals($attendu, $fourni);
    }

    /**
     * Rattache un dossier COMPTAFLOW existant à une entreprise GESTION-DE-SITES.
     * La liaison ne crée aucun utilisateur et ne modifie aucun paramétrage comptable.
     */
    public function provision(Request $request)
    {
        if (!$this->secretValide($request)) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
        }

        $data = $request->validate([
            'gestionsites_company_id' => ['required', 'integer', 'min:1'],
            'comptaflow_company_id' => ['required', 'integer', 'min:1'],
        ]);

        $company = Company::query()->find($data['comptaflow_company_id']);
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Dossier COMPTAFLOW introuvable.'], 404);
        }

        $dejaLiee = Company::query()
            ->where('gestionsites_company_id', $data['gestionsites_company_id'])
            ->first();

        if ($dejaLiee && (int) $dejaLiee->id !== (int) $company->id) {
            return response()->json([
                'success' => false,
                'message' => 'Cette entreprise GESTION-DE-SITES est déjà liée à un autre dossier COMPTAFLOW.',
            ], 409);
        }

        // Un dossier peut être lié à SELFLOW **et** à GESTION-DE-SITES (et à
        // d'autres applications) en même temps : COMPTAFLOW reçoit les
        // écritures, il ne trie pas les sources. Chaque source range ses clés
        // dans son propre espace (`SourceDeversement`), si bien que les deux
        // déversements ne peuvent ni se heurter ni se fondre. L'ancien refus
        // « déjà rattaché à SELFLOW » est donc tombé ; seul reste celui d'une
        // liaison **contradictoire** de la même source, ci-dessous.
        if ($company->gestionsites_company_id !== null
            && (int) $company->gestionsites_company_id !== (int) $data['gestionsites_company_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Ce dossier COMPTAFLOW est déjà lié à une autre entreprise GESTION-DE-SITES.',
            ], 409);
        }

        // La même contradiction, vue du registre COMPTA-APK : une application
        // GESTION-DE-SITES liée par jeton à une autre entreprise source.
        if ($contradiction = $this->contradictionDansLeRegistre($company, (int) $data['gestionsites_company_id'])) {
            return response()->json(['success' => false, 'message' => $contradiction], 409);
        }

        // Une liaison coupée dans la console reste coupée : la rétablir ici
        // contournerait la révocation.
        if ($this->revoqueeDansLeRegistre($company)) {
            return response()->json([
                'success' => false,
                'message' => 'La liaison GESTION-DE-SITES de ce dossier est révoquée dans la console COMPTA-APK. Rétablissez-la depuis la console.',
            ], 409);
        }

        $company->forceFill(['gestionsites_company_id' => $data['gestionsites_company_id']])->save();

        $cle = $company->cleGestionSitesEnClair();
        if (!$cle) {
            $cle = $company->poserUneCleGestionSites();
        }

        $this->reporterAuRegistre($company);

        Log::info('Liaison GESTION-DE-SITES établie', [
            'comptaflow_company_id' => $company->id,
            'gestionsites_company_id' => $company->gestionsites_company_id,
        ]);

        return response()->json([
            'success' => true,
            'company_id' => $company->id,
            'sync_key' => $cle,
            'message' => 'Liaison GESTION-DE-SITES établie.',
        ]);
    }

    /**
     * Une application GESTION-DE-SITES du registre déjà liée à ce dossier pour
     * une autre entreprise source ?
     */
    private function contradictionDansLeRegistre(Company $company, int $gestionSitesId): ?string
    {
        $applications = SourceDeversement::applicationsGestionDeSites();
        if ($applications->isEmpty()) {
            return null;
        }

        $autre = DB::table('integration_application_companies')
            ->whereIn('integration_application_id', $applications->pluck('id'))
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereNotNull('partner_company_id')
            ->where('partner_company_id', '<>', (string) $gestionSitesId)
            ->exists();

        return $autre
            ? 'Ce dossier COMPTAFLOW est déjà lié, dans le registre COMPTA-APK, à une autre entreprise GESTION-DE-SITES.'
            : null;
    }

    /** Le lien de ce dossier est-il révoqué dans la console, sans lien actif ? */
    private function revoqueeDansLeRegistre(Company $company): bool
    {
        $applications = SourceDeversement::applicationsGestionDeSites();
        if ($applications->isEmpty()) {
            return false;
        }

        $liens = DB::table('integration_application_companies')
            ->whereIn('integration_application_id', $applications->pluck('id'))
            ->where('company_id', $company->id)
            ->pluck('status');

        return $liens->isNotEmpty() && !$liens->contains('active');
    }

    /**
     * Reporte la liaison dans le registre, comme SELFLOW le fait déjà
     * (`ExternalCompanyController::synchroniserLiaisonApplicationSelflow`) :
     * c'est ce lien que la console révoque, et dont la révocation coupe la clé.
     * Seulement quand une seule application GESTION-DE-SITES active existe —
     * à plusieurs, rien ne dit laquelle appelle, et le choix revient à la
     * console.
     */
    private function reporterAuRegistre(Company $company): void
    {
        $actives = SourceDeversement::applicationsGestionDeSites()->where('status', 'active')->values();
        if ($actives->count() !== 1) {
            return;
        }

        $now = now();
        $cles = ['integration_application_id' => $actives[0]->id, 'company_id' => $company->id];
        $existant = DB::table('integration_application_companies')->where($cles)->first();

        if ($existant) {
            DB::table('integration_application_companies')->where('id', $existant->id)->update([
                'partner_company_id' => (string) $company->gestionsites_company_id,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('integration_application_companies')->insert($cles + [
            'partner_company_id' => (string) $company->gestionsites_company_id,
            'partner_company_name' => $company->company_name,
            'permissions' => json_encode(['referentiel', 'ecritures', 'pieces_justificatives']),
            'status' => 'active', 'linked_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /**
     * Liste les tiers déjà créés dans le dossier COMPTAFLOW lié.
     * GESTION-DE-SITES ne crée pas de tiers comptables : il choisit parmi ceux-ci.
     */
    public function listerTiers(Request $request)
    {
        $company = $request->attributes->get('entreprise_liee');
        if (!$company || $request->attributes->get('integration_origine') !== SourceDeversement::GESTION_DE_SITES) {
            return response()->json(['success' => false, 'message' => 'Liaison GESTION-DE-SITES introuvable.'], 404);
        }

        $tiers = \App\Models\PlanTiers::query()
            ->where('company_id', $company->id)
            ->orderBy('intitule')
            ->get(['id', 'numero_de_tiers', 'intitule', 'type_de_tiers', 'compte_general', 'ncc', 'rccm', 'email', 'telephone']);

        return response()->json(['success' => true, 'company_id' => $company->id, 'tiers' => $tiers]);
    }

    /** Vérifie une liaison existante à partir de sa clé propre. */
    public function verify(Request $request)
    {
        if (!$this->secretValide($request)) {
            return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
        }

        $company = $request->attributes->get('entreprise_liee');
        if (!$company || $request->attributes->get('integration_origine') !== SourceDeversement::GESTION_DE_SITES) {
            return response()->json(['success' => false, 'message' => 'Liaison GESTION-DE-SITES introuvable.'], 404);
        }

        if ($request->filled('gestionsites_company_id')
            && (int) $request->input('gestionsites_company_id') !== (int) $company->gestionsites_company_id) {
            return response()->json(['success' => false, 'message' => 'Identifiant GESTION-DE-SITES incorrect.'], 403);
        }

        return response()->json([
            'success' => true,
            'company_id' => $company->id,
            'gestionsites_company_id' => $company->gestionsites_company_id,
            'nom' => $company->company_name,
            'linked_at' => $company->gestionsites_linked_at,
            'last_deposit_at' => $company->gestionsites_last_deposit_at,
        ]);
    }
}
