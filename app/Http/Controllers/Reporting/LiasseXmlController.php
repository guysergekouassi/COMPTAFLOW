<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\IdentificationEntreprise;
use App\Services\Liasse\XmlDgi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Fichier XML de télédéclaration de la liasse (EDI e-impots) : récapitulatif,
 * contrôles bloquants, aperçu, génération et historique par exercice.
 * Le fichier est construit depuis la liasse affichée (DossierLiasse), jamais
 * depuis une autre source : ce qui est déclaré est ce qui est à l'écran.
 */
class LiasseXmlController extends Controller
{
    private const TABLE = 'liasse_xml_exports';

    public function __construct(private DossierLiasse $dossier, private XmlDgi $xml) {}

    /** Entreprise et exercice courants, l'exercice toujours vérifié contre l'entreprise. */
    private function contexte(): array
    {
        $user = Auth::user();
        $companyId = (int) session('current_company_id', $user->company_id);
        $exerciceId = session('current_exercice_id') ?? session('exercice_actif_id');

        $exercice = ($exerciceId ? ExerciceComptable::where('company_id', $companyId)->find($exerciceId) : null)
            ?? ExerciceComptable::where('company_id', $companyId)->where('is_active', 1)->first()
            ?? ExerciceComptable::where('company_id', $companyId)->orderByDesc('date_debut')->first();

        return [Company::findOrFail($companyId), $exercice];
    }

    /** Entrée du menu : le fichier suit le régime fiscal de l'entreprise (SN par défaut). */
    public function accueil(IdentificationEntreprise $ident)
    {
        [$entreprise] = $this->contexte();

        return redirect()->route('reporting.liasse.xml', ['regime' => $ident->regimeLiasse($entreprise) ?? 'sn']);
    }

    public function index(IdentificationEntreprise $identite, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        $attendu = $identite->regimeLiasse($entreprise);
        if ($attendu && $attendu !== $regime) {
            return redirect()->route('reporting.liasse.xml', ['regime' => $attendu])
                ->with('info', 'Le fichier suit le régime fiscal de l\'entreprise.');
        }
        if (!$exercice) {
            return redirect()->route('exercice_comptable')->with('error', 'Veuillez créer ou sélectionner un exercice.');
        }

        $d = $this->dossier->construire($entreprise, $exercice, $regime);
        $p = $this->xml->preparer($d);

        return view('reporting.liasse.xml', [
            'd' => $d,
            'p' => $p,
            'regime' => $regime,
            'historique' => $this->historique($entreprise->id, $exercice->id),
            'liens' => array_map(fn ($b) => $this->lienCorrection($regime, $b), $p['blocages']),
        ]);
    }

    /** Génère le fichier, le conserve, l'inscrit à l'historique et le télécharge ; refusé tant qu'un contrôle bloque. */
    public function generer(string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);

        $d = $this->dossier->construire($entreprise, $exercice, $regime);
        $p = $this->xml->preparer($d);
        if ($p['blocages']) {
            return redirect()->route('reporting.liasse.xml', ['regime' => $regime])
                ->with('error', 'Le fichier n\'a pas été généré : ' . count($p['blocages']) . ' point(s) bloquant(s) à corriger d\'abord.');
        }
        if (!$p['validation']['ok']) {
            return redirect()->route('reporting.liasse.xml', ['regime' => $regime])
                ->with('error', 'Le fichier n\'a pas été généré : il ne respecte pas le schéma EDI (' . implode(' ; ', $p['validation']['erreurs']) . ').');
        }

        $chemin = "liasse/{$entreprise->id}/{$exercice->id}/xml/" . $p['nom_fichier'];
        Storage::disk(DossierLiasse::DISQUE)->put($chemin, $p['xml']);
        if (Schema::hasTable(self::TABLE)) {
            DB::table(self::TABLE)->insert([
                'company_id' => $entreprise->id, 'exercice_id' => $exercice->id, 'user_id' => Auth::id(),
                'regime' => $regime, 'type_liasse' => $p['type'], 'nom_fichier' => $p['nom_fichier'],
                'empreinte' => $p['empreinte'], 'taille' => strlen($p['xml']),
                'nb_champs' => count($p['fixes']) + count($p['variables']), 'chemin' => $chemin,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return response($p['xml'], 200, self::entetes($p['nom_fichier']));
    }

    /** Nouveau téléchargement d'un fichier de l'historique (de l'entreprise courante uniquement). */
    public function telecharger(int $id)
    {
        [$entreprise] = $this->contexte();
        abort_unless(Schema::hasTable(self::TABLE), 404);
        $ligne = DB::table(self::TABLE)->where('company_id', $entreprise->id)->where('id', $id)->first();
        abort_unless($ligne && $ligne->chemin && Storage::disk(DossierLiasse::DISQUE)->exists($ligne->chemin), 404);

        return response(Storage::disk(DossierLiasse::DISQUE)->get($ligne->chemin), 200, self::entetes($ligne->nom_fichier));
    }

    private static function entetes(string $nom): array
    {
        return [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nom . '"',
            'Cache-Control' => 'no-store',
        ];
    }

    private function historique(int $companyId, int $exerciceId): array
    {
        if (!Schema::hasTable(self::TABLE)) {
            return [];
        }

        return DB::table(self::TABLE . ' as x')
            ->leftJoin('users as u', 'u.id', '=', 'x.user_id')
            ->where('x.company_id', $companyId)->where('x.exercice_id', $exerciceId)
            ->orderByDesc('x.id')->limit(50)
            ->get(['x.*', 'u.name as auteur'])->all();
    }

    /** Lien vers la page de la liasse qui porte la correction (la zone à saisir reçoit le curseur). */
    private function lienCorrection(string $regime, array $b): ?string
    {
        if (!$b['page']) {
            return null;
        }
        $q = $b['champ'] ? ['regime' => $regime, 'champ' => $b['champ']] : ['regime' => $regime];

        return route('reporting.liasse.regime', $q) . '#feuille-' . $b['page'];
    }
}
