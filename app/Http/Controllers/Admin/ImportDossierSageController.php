<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ImportStaging;
use App\Services\Import\Sage\ImportDossierSage;
use App\Support\SchemaDisponible;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Importation de données › Dossier Sage complet (.mae).
 *
 * Le fichier ne quitte pas le navigateur : l'écran envoie ici, en JSON et par
 * lots, ce qui doit être créé ou mis à jour. Tout est limité à l'entreprise
 * ouverte ; si la personne en change en cours de route, l'import s'arrête.
 */
class ImportDossierSageController extends Controller
{
    /** Où en est ComptaFlow pour ce dossier (lecture seule). */
    public function etat(Request $request): JsonResponse
    {
        return $this->faire(function () use ($request) {
            $d = $request->validate(self::regles());

            return $this->service()->etat((string) ($d['nom'] ?? ''), $d['exercices']);
        });
    }

    public function ouvrir(Request $request): JsonResponse
    {
        return $this->faire(function () use ($request) {
            $d = $request->validate(self::regles() + ['fichier' => 'required|string|max:255', 'entreprise_id' => 'required|integer']);
            abort_unless((int) $d['entreprise_id'] === $this->entrepriseId(), 409, "L'entreprise ouverte a changé depuis la lecture du fichier. Rechargez la page.");
            $ouvert = $this->service()->ouvrir($d['fichier'], (string) ($d['nom'] ?? ''), $d['exercices']);

            return ['import' => $ouvert['import']->id, 'exercices_crees' => $ouvert['crees']];
        });
    }

    public function referentiel(Request $request, int $id, string $nature): JsonResponse
    {
        return $this->faire(function () use ($request, $id, $nature) {
            $import = $this->import($id);
            $lignes = $this->liste($request, 'lignes', 20000);
            $referentiel = $this->service()->referentiel();
            $largeur = ['comptes' => 2, 'tiers' => 4, 'journaux' => 5, 'sections' => 3][$nature];
            $lignes = array_map(fn ($l) => array_pad(array_values(array_slice($l, 0, $largeur)), $largeur, ''), $lignes);
            $bilan = \Illuminate\Support\Facades\DB::transaction(fn () => $referentiel->{$nature}($lignes));
            if ($nature === 'journaux') {
                $this->service()->ouvrirLesJournaux($import);
            }

            return $bilan;
        });
    }

    public function ecritures(Request $request, int $id): JsonResponse
    {
        return $this->faire(function () use ($request, $id) {
            return $this->service()->ecritures($this->import($id), $this->liste($request, 'pieces', 5000));
        });
    }

    public function terminer(Request $request, int $id): JsonResponse
    {
        return $this->faire(function () use ($request, $id) {
            return $this->service()->terminer(
                $this->import($id), $this->liste($request, 'disparues', 60), $request->boolean('retirer'),
                $this->liste($request, 'totaux', 60), $this->liste($request, 'remarques', 100), (array) $request->input('referentiel')
            );
        });
    }

    /**
     * Une liste de listes (ou de textes). Contrôlée à la main : les règles
     * « lignes.* » de Laravel deviennent très lentes sur des milliers de lignes ;
     * chaque valeur est vérifiée à l'enregistrement.
     */
    private function liste(Request $request, string $champ, int $max): array
    {
        $liste = $request->input($champ);
        abort_unless(is_array($liste) && count($liste) <= $max, 422, "Envoi incomplet ($champ).");
        if (in_array($champ, ['lignes', 'pieces', 'disparues', 'totaux'], true)) {
            abort_if(array_filter($liste, fn ($l) => !is_array($l)), 422, "Envoi incomplet ($champ).");
        }

        return $liste;
    }

    private static function regles(): array
    {
        return [
            'nom' => 'nullable|string|max:100',
            'exercices' => 'required|array|min:1|max:60',
            'exercices.*.debut' => 'required|date_format:Y-m-d',
            'exercices.*.fin' => 'required|date_format:Y-m-d',
            'exercices.*.premier' => 'nullable|date_format:Y-m-d',
            'exercices.*.dernier' => 'nullable|date_format:Y-m-d',
            'exercices.*.regle' => 'nullable|in:tout,reports',
        ];
    }

    private function entrepriseId(): int
    {
        return (int) session('current_company_id', Auth::user()->company_id);
    }

    private function service(): ImportDossierSage
    {
        return new ImportDossierSage(Company::findOrFail($this->entrepriseId()), Auth::user());
    }

    /** L'import en cours, dans l'entreprise ouverte seulement. */
    private function import(int $id): ImportStaging
    {
        $import = ImportStaging::where('company_id', $this->entrepriseId())->where('type', ImportDossierSage::TYPE)->find($id);
        abort_unless($import && $import->status === 'processing', 409, "Cet import n'est plus en cours dans l'entreprise ouverte. Rechargez la page et déposez le fichier à nouveau.");

        return $import;
    }

    /** Un message clair à l'écran, le détail technique au journal du serveur. */
    private function faire(callable $action): JsonResponse
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '1G');
        if (!SchemaDisponible::table('sage_correspondances') || !SchemaDisponible::colonne('ecriture_comptables', 'cle_sage')) {
            return response()->json(['message' => "La base de données n'est pas à jour : lancez « php artisan migrate » sur le serveur, puis recommencez."], 503);
        }
        try {
            return response()->json($action());
        } catch (\Illuminate\Validation\ValidationException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Import Sage : ' . $e->getMessage(), ['exception' => $e]);

            return response()->json(['message' => "L'enregistrement a échoué. Rien n'est à moitié enregistré : déposez le même fichier à nouveau, l'import reprendra où il s'est arrêté."], 500);
        }
    }
}
