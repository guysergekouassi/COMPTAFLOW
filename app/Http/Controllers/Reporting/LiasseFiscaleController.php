<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Services\Liasse\DossierLiasse;
use App\Services\Liasse\IdentificationEntreprise;
use App\Services\Liasse\LiasseSyscohada;
use App\Services\Liasse\OuvertureReconstruite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Liasse fiscale DGI (Système Normal et Système Minimal de Trésorerie).
 *
 * Les états sont calculés depuis la balance de l'exercice (LiasseSyscohada),
 * assemblés dans l'ordre officiel (DossierLiasse) et affichés feuille par
 * feuille : ce qui est à l'écran est exactement ce qui est téléchargé.
 * Les états 301 et 302 sont déposés en PDF par entreprise et par exercice,
 * puis insérés derrière leur intercalaire.
 */
class LiasseFiscaleController extends Controller
{
    public function __construct(private DossierLiasse $dossier) {}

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

    public static function formateur(): \Closure
    {
        return function ($v) {
            $v = round((float) $v);

            return $v == 0 ? '' : ($v < 0 ? '-' : '') . number_format(abs($v), 0, ',', ' ');
        };
    }

    /** Entrée du menu : la liasse suit le régime fiscal de l'entreprise (SN par défaut). */
    public function accueil(IdentificationEntreprise $ident)
    {
        [$entreprise] = $this->contexte();

        return redirect()->route('reporting.liasse.regime', ['regime' => $ident->regimeLiasse($entreprise) ?? 'sn']);
    }

    public function index(IdentificationEntreprise $identite, string $regime = 'sn')
    {
        [$entreprise, $exercice] = $this->contexte();
        $attendu = $identite->regimeLiasse($entreprise);
        if ($attendu && $attendu !== $regime) {
            return redirect()->route('reporting.liasse.regime', ['regime' => $attendu])
                ->with('info', 'La liasse affichée suit le régime fiscal de l\'entreprise.');
        }
        if (!$exercice) {
            return redirect()->route('exercice_comptable')->with('error', 'Veuillez créer ou sélectionner un exercice.');
        }

        $d = $this->dossier->construire($entreprise, $exercice, $regime);

        return view('reporting.liasse.index', [
            'd' => $d,
            'nf' => self::formateur(),
            'regime' => $regime,
            'ia' => DossierLiasse::iaDisponible($entreprise->id),
        ]);
    }

    /**
     * PDF de la liasse complète, d'une seule feuille (?page=CODE, intercalaire compris
     * même s'il n'est pas retenu) ou des pages de garde et intercalaires (?pages=intercalaires).
     */
    public function pdf(Request $request, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);

        $d = $this->dossier->construire($entreprise, $exercice, $regime);
        $mono = $request->input('couleur') === 'nb';
        $seule = $request->input('page');
        $gardes = $request->input('pages') === 'intercalaires';

        $pages = array_values(array_filter($d['pages'], fn ($p) => match (true) {
            (bool) $seule => $p['code'] === $seule && !$p['fichier'],
            $gardes => !$p['fichier'] && ($p['intercalaire'] || in_array($p['code'], ['COUVERTURE', 'GARDE'], true)),
            default => $p['inclus'],
        }));
        abort_if(empty($pages), 404, 'Page inconnue.');

        // Découpage : suites de feuilles HTML, entrecoupées des fichiers 301 / 302.
        $segments = [];
        $courant = [];
        foreach ($pages as $p) {
            if ($p['fichier']) {
                if ($courant) {
                    $segments[] = ['html' => $courant];
                    $courant = [];
                }
                $segments[] = ['fichier' => $d['annexes'][$p['annexe']]];
            } else {
                $courant[] = $p;
            }
        }
        if ($courant) {
            $segments[] = ['html' => $courant];
        }

        $nom = 'liasse_' . $regime . '_' . Str::slug($entreprise->company_name) . '_' . \Carbon\Carbon::parse($exercice->date_fin)->format('Y')
            . ($seule ? '_' . strtolower($seule) : ($gardes ? '_intercalaires' : '')) . '.pdf';

        $rendre = fn (array $feuilles) => self::rendrePdf($d, $feuilles, $mono);

        // Cas simple : pas de fichier à insérer.
        if (count($segments) === 1 && isset($segments[0]['html'])) {
            return response($rendre($segments[0]['html']), 200, $this->entetes($nom));
        }

        $tmp = storage_path('app/mpdf');
        if (!is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }
        $fusion = new \Mpdf\Mpdf(['tempDir' => $tmp, 'format' => 'A4']);
        $fichiersTemp = [];
        foreach ($segments as $s) {
            if (isset($s['html'])) {
                $f = $tmp . '/seg_' . Str::random(8) . '.pdf';
                file_put_contents($f, $rendre($s['html']));
                $fichiersTemp[] = $f;
            } else {
                $f = Storage::disk(DossierLiasse::DISQUE)->path($s['fichier']['chemin']);
            }
            try {
                $n = $fusion->setSourceFile($f);
                for ($i = 1; $i <= $n; $i++) {
                    $tpl = $fusion->importPage($i);
                    $taille = $fusion->getTemplateSize($tpl);
                    $fusion->AddPageByArray(['orientation' => $taille['width'] > $taille['height'] ? 'L' : 'P', 'sheet-size' => [$taille['width'], $taille['height']]]);
                    $fusion->useTemplate($tpl);
                }
            } catch (\Throwable $e) {
                $fusion->AddPage();
                $fusion->WriteHTML('<p style="font-family:sans-serif;font-size:12pt;margin-top:80mm;text-align:center;">Le fichier « ' . e($s['fichier']['nom'] ?? 'joint') . ' » n\'a pas pu être inséré automatiquement.<br>Joignez-le séparément à la liasse.</p>');
            }
        }
        $contenu = $fusion->Output('', 'S');
        foreach ($fichiersTemp as $f) {
            @unlink($f);
        }

        return response($contenu, 200, $this->entetes($nom));
    }

    /** PDF (dompdf) des feuilles données : même vue qu'à l'écran, adaptée aux limites de dompdf. */
    public static function rendrePdf(array $d, array $feuilles, bool $mono): string
    {
        $html = view('reporting.liasse.pdf', ['d' => $d, 'nf' => self::formateur(), 'feuilles' => $feuilles, 'mono' => $mono, 'pdf' => true])->render();

        return \PDF::loadHTML(\App\Services\Liasse\HtmlPdf::adapter($html))->setPaper('a4')->output();
    }

    private function entetes(string $nom): array
    {
        return [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nom . '"',
            'Cache-Control' => 'no-store',
        ];
    }

    /**
     * Saisies de l'exercice (activités R2, effectifs 27B, commentaires des notes,
     * textes de la note 2, réintégrations…) : champs[clé] = texte ou tableau.
     */
    public function donnees(Request $request, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);

        $valeurs = [];
        foreach ((array) $request->input('champs', []) as $cle => $v) {
            if (!preg_match('/^[a-z0-9_]{1,60}$/', (string) $cle)) {
                continue;
            }
            if (is_array($v)) {
                $v = json_encode(array_slice($v, 0, 50), JSON_UNESCAPED_UNICODE);
            }
            $v = $v === null ? null : mb_substr(trim((string) $v), 0, 5000);
            $valeurs[$cle] = $v === '' ? null : $v;
        }
        $this->dossier->ecrire($entreprise->id, $exercice->id, DossierLiasse::PAGE_SAISIES, $valeurs);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->to(route('reporting.liasse.regime', $regime) . ($request->input('ancre') ? '#' . preg_replace('/[^A-Za-z0-9_-]/', '', $request->input('ancre')) : ''))
            ->with('success', 'Saisies enregistrées.');
    }

    /** Saisie directe sur une feuille : un champ, enregistré à la sortie de la zone. */
    public function champ(Request $request, string $regime, \App\Services\Liasse\ChampsLiasse $champs)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $data = $request->validate(['champ' => 'required|string|max:120', 'valeur' => 'nullable|string|max:5000']);

        return response()->json(['ok' => true] + $champs->enregistrer($entreprise, $exercice, $regime, $data['champ'], $data['valeur'] ?? null));
    }

    /** Commentaire proposé pour une note (règles, ou IA si elle est active pour l'entreprise). */
    public function proposition(Request $request, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $note = (string) $request->input('note');
        $d = $this->dossier->construire($entreprise, $exercice, $regime);
        abort_unless(isset($d['notes'][$note]), 404);

        $texte = $this->dossier->proposerCommentaire($d['notes'][$note]);
        if ($request->input('source') === 'ia') {
            $ia = $this->dossier->proposerCommentaireIa($entreprise->id, Auth::user(), $d['notes'][$note], $texte);
            if ($ia === null) {
                return response()->json(['texte' => $texte, 'source' => 'regles', 'message' => 'L\'IA n\'a pas pu répondre : proposition établie par les règles.']);
            }

            return response()->json(['texte' => $ia, 'source' => 'ia']);
        }

        return response()->json(['texte' => $texte, 'source' => 'regles']);
    }

    /** Saisie d'une ligne FF…FQ du TFT (vide = retour au calcul). */
    public function tft(Request $request, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);

        $data = $request->validate([
            'ref' => 'required|in:' . implode(',', LiasseSyscohada::TFT_SAISIES),
            'valeur' => 'nullable|string|max:30',
        ]);
        $valeur = trim((string) ($data['valeur'] ?? ''));
        $valeur = $valeur === '' ? null : str_replace([' ', "\u{00a0}", ','], ['', '', '.'], $valeur);
        if ($valeur !== null && !is_numeric($valeur)) {
            return response()->json(['message' => 'Montant invalide.'], 422);
        }
        $this->dossier->ecrire($entreprise->id, $exercice->id, DossierLiasse::PAGE_TFT, [$data['ref'] => $valeur]);

        return response()->json(['ok' => true]);
    }

    public function deposer(Request $request, string $regime, string $type)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);

        $request->validate(['fichier' => 'required|file|mimes:pdf|max:20480']);
        $this->dossier->deposerAnnexe($entreprise->id, $exercice->id, $type, $request->file('fichier'));

        return redirect()->to(route('reporting.liasse.regime', $regime) . '#feuille-ETAT_' . $type)
            ->with('success', "État {$type} déposé : il sera inséré derrière son intercalaire.");
    }

    public function retirer(string $regime, string $type)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $this->dossier->retirerAnnexe($entreprise->id, $exercice->id, $type);

        return redirect()->to(route('reporting.liasse.regime', $regime) . '#feuille-ETAT_' . $type)
            ->with('success', "État {$type} retiré : sa place est conservée, il est sauté dans la numérotation.");
    }

    /** État 301 / 302 déposé : affiché, ou téléchargé avec ?telecharger=1. */
    public function voirAnnexe(Request $request, string $regime, string $type)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $a = $this->dossier->annexes($entreprise->id, $exercice->id)[$type] ?? null;
        abort_unless($a, 404);

        return response()->file(Storage::disk(DossierLiasse::DISQUE)->path($a['chemin']), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('telecharger') ? 'attachment' : 'inline') . '; filename="etat_' . $type . '.pdf"',
        ]);
    }

    /**
     * Reconstruit la colonne N-1 à partir des à-nouveaux de l'exercice.
     * Avec « etape » (lecture, equilibre, calcul, enregistrement) : exécute cette
     * étape et répond en JSON (barre de progression) ; sans : tout le processus.
     */
    public function ouvertureReconstruire(Request $request, OuvertureReconstruite $ouverture, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $request->validate(['etape' => 'nullable|in:' . implode(',', array_keys(OuvertureReconstruite::ETAPES))]);

        $r = $request->filled('etape')
            ? $ouverture->etape($request->input('etape'), $exercice, (int) $entreprise->id, Auth::id())
            : $ouverture->reconstruire($exercice, (int) $entreprise->id, Auth::id());
        $r['import_url'] = self::urlImport();

        if ($request->expectsJson()) {
            return response()->json($r, $r['ok'] ? 200 : 422);
        }

        return redirect()->route('reporting.liasse.regime', $regime)
            ->with($r['ok'] ? 'success' : 'ouverture_refus', $r['ok'] ? 'Colonne N-1 reconstruite à partir des à-nouveaux.' : $r['message']);
    }

    public function ouvertureAnnuler(OuvertureReconstruite $ouverture, string $regime)
    {
        [$entreprise, $exercice] = $this->contexte();
        abort_unless($exercice, 404);
        $ouverture->annuler((int) $entreprise->id, $exercice->id);

        return redirect()->route('reporting.liasse.regime', $regime)
            ->with('success', 'Reconstruction annulée : la colonne N-1 et la trésorerie d\'ouverture du TFT sont de nouveau vides.');
    }

    /** Écran d'import des écritures historiques (balance, à-nouveaux, journaux des exercices précédents). */
    public static function urlImport(): string
    {
        return \Illuminate\Support\Facades\Route::has('admin.config.external_import')
            ? route('admin.config.external_import', ['type' => 'courant'])
            : route('admin.import.hub');
    }
}
