<?php

namespace App\Http\Controllers;

use App\Models\PlanComptable;
use Illuminate\Support\Facades\Auth;
use App\Models\EcritureComptable;
use App\Models\GrandLivre;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\GrandLivreExport;
use App\Exports\GrandLivreReportExport;
use App\Models\ExerciceComptable;

class GrandLivreController extends Controller
{
    public function index(Request $request)
    {
        $user      = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $PlanComptable = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->orderBy('numero_de_compte', 'asc')
            ->get();

        // Récupérer l'exercice en cours (priorité : contexte session > actif > non clôturé)
        $contextExerciceId = session('current_exercice_id');
        $exerciceEnCours   = null;

        if ($contextExerciceId) {
            $exerciceEnCours = ExerciceComptable::where('id', $contextExerciceId)
                ->where('company_id', $companyId)
                ->first();
        }
        if (!$exerciceEnCours) {
            $exerciceEnCours = ExerciceComptable::where('company_id', $companyId)
                ->where('is_active', 1)
                ->first();
        }
        if (!$exerciceEnCours) {
            $exerciceEnCours = ExerciceComptable::where('company_id', $companyId)
                ->where('cloturer', 0)
                ->orderBy('date_debut', 'desc')
                ->first();
        }

        $grandLivre = $exerciceEnCours
            ? GrandLivre::where('company_id', $companyId)
                ->whereDate('date_debut', '>=', \Carbon\Carbon::parse($exerciceEnCours->date_debut)->toDateString())
                ->whereDate('date_fin', '<=', \Carbon\Carbon::parse($exerciceEnCours->date_fin)->toDateString())
                ->orderByDesc('created_at')
                ->get()
            : GrandLivre::where('company_id', $companyId)
                ->orderByDesc('created_at')
                ->get();

        return view('accounting_ledger', compact('PlanComptable', 'grandLivre', 'companyId', 'exerciceEnCours'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Génération Grand Livre (PDF / Excel / CSV)
    // ─────────────────────────────────────────────────────────────────────────
    public function generateGrandLivre(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $request->validate([
                'date_debut'          => 'required|date',
                'date_fin'            => 'required|date|after_or_equal:date_debut',
                'plan_comptable_id_1' => 'required|exists:plan_comptables,id',
                'plan_comptable_id_2' => 'required|exists:plan_comptables,id',
                'format_fichier'      => 'nullable|in:pdf,excel,csv',
                'display_mode'        => 'nullable|in:origine,comptaflow,both',
            ]);

            $user          = Auth::user();
            $companyId     = session('current_company_id', $user->company_id);
            $company = \App\Models\Company::withoutGlobalScopes()->findOrFail($companyId);
            $format        = $request->format_fichier ?? 'pdf';
            $displayMode   = $request->display_mode   ?? 'comptaflow';
            $exerciceId    = session('current_exercice_id');

            [$compte1, $compte2, $min, $max] = $this->resolveAccountRange($companyId, $request);

            // ── 1 requête SQL plate (JOIN BETWEEN — sans whereIn massif) ───
            $ecritures = $this->fetchEcrituresFlat(
                $companyId, $min, $max, $request->date_debut, $request->date_fin, $exerciceId
            );

            $count = $ecritures->count();

            // ── Soldes initiaux (1 seule requête GROUP BY) ─────────────────
            $soldesInitiaux = $this->fetchSoldesInitiaux(
                $companyId, $min, $max, $request->date_debut, $exerciceId
            );

            // ── Excel / CSV ────────────────────────────────────────────────
            if ($format === 'excel') {
                $filename = "grand_livre_excel_{$compte1->numero_de_compte}_{$compte2->numero_de_compte}_" . now()->format('YmdHis') . '.xlsx';
                $export = new GrandLivreReportExport(
                    $ecritures,
                    $soldesInitiaux,
                    $company->company_name ?? 'Non défini',
                    $request->date_debut,
                    $request->date_fin,
                    $compte1->numero_de_compte . ' à ' . $compte2->numero_de_compte,
                    $displayMode
                );
                Excel::store($export, $filename, 'grand_livres');
                GrandLivre::create($this->livreData($request, $user, $format, $filename));

                return back()
                    ->with('success', "Excel Grand Livre généré avec succès ! ({$count} écritures)")
                    ->with('generated_file', asset('grand_livres/' . rawurlencode($filename)));
            }

            if ($format === 'csv') {
                $filename = "grand_livre_csv_{$compte1->numero_de_compte}_{$compte2->numero_de_compte}_" . now()->format('YmdHis') . '.csv';
                Excel::store(new GrandLivreExport($ecritures, $soldesInitiaux), $filename, 'grand_livres');
                GrandLivre::create($this->livreData($request, $user, $format, $filename));

                return back()
                    ->with('success', "CSV Grand Livre généré avec succès ! ({$count} écritures)")
                    ->with('generated_file', asset('grand_livres/' . rawurlencode($filename)));
            }

            // ── PDF via mPDF (génération native, sans parsing HTML) ──────────
            $filename        = "grand_livre_{$compte1->numero_de_compte}_{$compte2->numero_de_compte}_" . now()->format('YmdHis') . '.pdf';
            $titre           = 'Grand-livre des comptes';
            $grandLivresPath = public_path('grand_livres/');
            if (!file_exists($grandLivresPath)) {
                mkdir($grandLivresPath, 0777, true);
            }

            (new \App\Services\GrandLivrePdfService())->generate(
                $ecritures, $soldesInitiaux, $titre, $displayMode,
                $company->company_name ?? 'Non défini',
                $request->date_debut, $request->date_fin,
                $compte1->numero_de_compte, $compte2->numero_de_compte,
                $grandLivresPath . $filename
            );

            GrandLivre::create($this->livreData($request, $user, $format, $filename));

            return back()
                ->with('success', "PDF Grand Livre généré avec succès ! ({$count} écritures)")
                ->with('generated_file', asset('grand_livres/' . rawurlencode($filename)));

        } catch (\Exception $e) {
            Log::error('Erreur grand livre : ' . $e->getMessage());
            return back()->with('error', 'Une erreur est survenue : ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Prévisualisation (retourne une URL JSON)
    // ─────────────────────────────────────────────────────────────────────────
    public function previewGrandLivre(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $request->validate([
                'date_debut'          => 'required|date',
                'date_fin'            => 'required|date|after_or_equal:date_debut',
                'plan_comptable_id_1' => 'required|exists:plan_comptables,id',
                'plan_comptable_id_2' => 'required|exists:plan_comptables,id',
                'display_mode'        => 'nullable|in:origine,comptaflow,both',
                'format_fichier'      => 'nullable|in:pdf,excel,csv',
            ]);

            $user        = Auth::user();
            $companyId   = session('current_company_id', $user->company_id);
            $company = \App\Models\Company::withoutGlobalScopes()->findOrFail($companyId);
            $displayMode = $request->display_mode ?? 'comptaflow';
            $exerciceId  = session('current_exercice_id');

            [$compte1, $compte2, $min, $max] = $this->resolveAccountRange($companyId, $request);

            $ecritures      = $this->fetchEcrituresFlat($companyId, $min, $max, $request->date_debut, $request->date_fin, $exerciceId);
            $soldesInitiaux = $this->fetchSoldesInitiaux($companyId, $min, $max, $request->date_debut, $exerciceId);

            if (($request->format_fichier ?? 'pdf') === 'excel') {
                $export = new GrandLivreReportExport(
                    $ecritures,
                    $soldesInitiaux,
                    $company->company_name ?? 'Non défini',
                    $request->date_debut,
                    $request->date_fin,
                    $compte1->numero_de_compte . ' à ' . $compte2->numero_de_compte,
                    $displayMode
                );
                $preview = $export->previewData();
                $fileName = 'preview_grand_livre_excel_' . uniqid() . '.html';
                $directory = public_path('previews');
                if (!is_dir($directory)) mkdir($directory, 0775, true);
                $html = view('accounting.exports.preview', [
                    'title' => 'Grand livre des comptes',
                    'note' => 'Impression définitive',
                    'company' => $company->company_name ?? 'Non défini',
                    'dateDebut' => \Carbon\Carbon::parse($request->date_debut)->format('d/m/Y'),
                    'dateFin' => \Carbon\Carbon::parse($request->date_fin)->format('d/m/Y'),
                    'range' => $compte1->numero_de_compte . ' à ' . $compte2->numero_de_compte,
                    'printedAt' => now()->format('d/m/Y à H:i:s'),
                    'headers' => $preview['headers'],
                    'rows' => $preview['rows'],
                ])->render();
                file_put_contents($directory . '/' . $fileName, $html);
                return response()->json(['success' => true, 'format' => 'excel', 'url' => asset('previews/' . $fileName)]);
            }


            $titre = 'Prévisualisation Grand-livre des comptes';

            $fileName = 'preview_grand_livre_' . time() . '.pdf';
            $filePath = public_path('previews/' . $fileName);
            if (!file_exists(public_path('previews'))) {
                mkdir(public_path('previews'), 0777, true);
            }

            (new \App\Services\GrandLivrePdfService())->generate(
                $ecritures, $soldesInitiaux, $titre, $displayMode,
                $company->company_name ?? 'Non défini',
                $request->date_debut, $request->date_fin,
                $compte1->numero_de_compte, $compte2->numero_de_compte,
                $filePath
            );

            return response()->json(['success' => true, 'url' => asset('previews/' . $fileName)]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error'   => 'Données invalides : ' . implode(', ', collect($e->errors())->flatten()->all()),
            ], 422);
        } catch (\Exception $e) {
            Log::error('GrandLivre Preview Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Suppression
    // ─────────────────────────────────────────────────────────────────────────
    public function destroy($id)
    {
        try {
            $livre    = GrandLivre::findOrFail($id);
            $filePath = public_path('grand_livres/' . $livre->grand_livre);
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
            $livre->delete();
            return redirect()->back()->with('success', 'Grand livre supprimé avec succès.');
        } catch (\Exception $e) {
            Log::error('Erreur suppression grand livre : ' . $e->getMessage());
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la suppression.');
        }
    }

    // ═════════════════════════════════════════════════════════════════════════
    //  HELPERS PRIVÉS
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * UNE SEULE requête SQL optimisée.
     * INNER JOIN sur plan_comptables avec condition BETWEEN sur numero_de_compte
     * → Pas de whereIn massif, MySQL utilise les index.
     */
    private function fetchEcrituresFlat(int $companyId, string $min, string $max, string $dateDebut, string $dateFin, ?int $exerciceId)
    {
        $query = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as pc', function ($join) use ($companyId, $min, $max) {
                $join->on('e.plan_comptable_id', '=', 'pc.id')
                     ->where('pc.company_id', '=', $companyId)
                     ->where('pc.numero_de_compte', '>=', $min)
                     ->where('pc.numero_de_compte', '<=', $max);
            })
            ->leftJoin('plan_tiers as pt', 'e.plan_tiers_id', '=', 'pt.id')
            ->leftJoin('code_journals as cj', 'e.code_journal_id', '=', 'cj.id')
            ->leftJoin('lettrages as ltr', 'e.lettrage_id', '=', 'ltr.id')
            ->where('e.company_id', $companyId)
            ->whereBetween('e.date', [$dateDebut, $dateFin])
            ->select([
                'e.id',
                'e.date',
                'e.n_saisie',
                'e.n_saisie_user',
                'e.description_operation',
                'e.reference_piece',
                'e.plan_comptable_id',
                'e.plan_tiers_id',
                'e.code_journal_id',
                'e.debit',
                'e.credit',
                DB::raw('ltr.code             as lettrage_code'),
                DB::raw('pc.numero_de_compte  as pc_numero'),
                DB::raw('pc.numero_original   as pc_numero_original'),
                DB::raw('pc.intitule          as pc_intitule'),
                DB::raw('pt.numero_de_tiers   as pt_numero'),
                DB::raw('pt.numero_original   as pt_numero_original'),
                DB::raw('pt.intitule          as pt_intitule'),
                DB::raw('cj.code_journal      as cj_code'),
                DB::raw('cj.numero_original   as cj_numero_original'),
            ])
            ->orderBy('pc.numero_de_compte', 'asc')
            ->orderBy('e.date', 'asc')
            ->orderBy('e.n_saisie', 'asc');

        if ($exerciceId) {
            $query->where('e.exercices_comptables_id', $exerciceId);
        }

        return $query->get()->map(function ($row) {
            $row->planComptable = (object)[
                'numero_de_compte' => $row->pc_numero,
                'numero_original'  => $row->pc_numero_original,
                'intitule'         => $row->pc_intitule,
            ];
            $row->planTiers = $row->pt_numero ? (object)[
                'numero_de_tiers' => $row->pt_numero,
                'numero_original' => $row->pt_numero_original,
                'intitule'        => $row->pt_intitule,
            ] : null;
            $row->codeJournal = $row->cj_code ? (object)[
                'code_journal'    => $row->cj_code,
                'numero_original' => $row->cj_numero_original,
            ] : null;
            $row->lettrage = $row->lettrage_code ?? '';
            return $row;
        });
    }

    /**
     * Soldes initiaux via JOIN BETWEEN — sans whereIn massif.
     */
    private function fetchSoldesInitiaux(int $companyId, string $min, string $max, string $dateDebut, ?int $exerciceId): array
    {
        $query = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as pc', function ($join) use ($companyId, $min, $max) {
                $join->on('e.plan_comptable_id', '=', 'pc.id')
                     ->where('pc.company_id', '=', $companyId)
                     ->where('pc.numero_de_compte', '>=', $min)
                     ->where('pc.numero_de_compte', '<=', $max);
            })
            ->where('e.company_id', $companyId)
            ->where('e.date', '<', $dateDebut)
            ->selectRaw('e.plan_comptable_id, SUM(e.debit) as si_debit, SUM(e.credit) as si_credit')
            ->groupBy('e.plan_comptable_id');

        if ($exerciceId) {
            $query->where('e.exercices_comptables_id', $exerciceId);
        }

        $result = [];
        foreach ($query->get() as $row) {
            $d = (float) $row->si_debit;
            $c = (float) $row->si_credit;
            $result[$row->plan_comptable_id] = ['debit' => $d, 'credit' => $c, 'solde' => $d - $c];
        }
        return $result;
    }

    /**
     * Résout la plage min/max des numéros de comptes.
     */
    private function resolveAccountRange(int $companyId, Request $request): array
    {
        $compte1 = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->findOrFail($request->plan_comptable_id_1);
        $compte2 = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->findOrFail($request->plan_comptable_id_2);

        $v1  = (string) $compte1->numero_de_compte;
        $v2  = (string) $compte2->numero_de_compte;
        $min = strcmp($v1, $v2) <= 0 ? $v1 : $v2;
        $max = strcmp($v1, $v2) <= 0 ? $v2 : $v1;

        return [$compte1, $compte2, $min, $max];
    }

    /**
     * Construit et configure l'instance DOMPDF avec les options de performance optimales.
     */
    private function buildDompdf()
    {
        $pdf = app('dompdf.wrapper');
        $domPdf = $pdf->getDomPDF();
        $domPdf->set_option('isPhpEnabled', true);
        $domPdf->set_option('enable_font_subsetting', false);  // 10x plus rapide
        $domPdf->set_option('isHtml5ParserEnabled', false);    // Parser standard = plus léger
        $domPdf->set_option('isRemoteEnabled', false);          // Pas de ressources distantes
        $domPdf->set_option('defaultFont', 'helvetica');
        return $pdf;
    }

    /**
     * Données communes pour enregistrement GrandLivre en BD.
     */
    private function livreData(Request $request, $user, string $format, string $filename): array
    {
        // company_id : TOUJOURS l'entreprise active en session (mode switch / multi-sociétés),
        // sinon la ligne créée est filtrée par le TenantScope et n'apparaît jamais dans la liste.
        $companyId = session('current_company_id', $user->company_id);

        return [
            'date_debut'          => $request->date_debut,
            'date_fin'            => $request->date_fin,
            'plan_comptable_id_1' => $request->plan_comptable_id_1,
            'plan_comptable_id_2' => $request->plan_comptable_id_2,
            'format'              => $format,
            'grand_livre'         => $filename,
            'user_id'             => $user->id,
            'company_id'          => $companyId,
        ];
    }
}
