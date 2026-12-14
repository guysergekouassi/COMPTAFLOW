<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Support\DroitsSuperAdmin;
use Illuminate\Http\Request;

/**
 * « Mon compte » du super admin : une seule page, trois sections choisies par
 * trois boutons — Archives des suppressions, Corbeille des entreprises, Mot de
 * passe. Les anciennes adresses (/superadmin/archives, /corbeille,
 * /mot-de-passe) y renvoient.
 *
 * Un super admin secondaire sans l'espace « Archives & corbeille » ne voit que
 * son mot de passe.
 */
class SuperAdminMonCompteController extends Controller
{
    public const SECTIONS = ['archives', 'corbeille', 'mot_de_passe'];

    public function index(Request $request)
    {
        $user = $request->user();
        $voitArchives = DroitsSuperAdmin::autorise($user, 'superadmin.archives');
        $voitCorbeille = DroitsSuperAdmin::autorise($user, 'superadmin.corbeille');

        $permises = array_values(array_filter(self::SECTIONS, fn ($s) => match ($s) {
            'archives' => $voitArchives,
            'corbeille' => $voitCorbeille,
            default => true,
        }));

        $section = $request->input('section');
        if (!in_array($section, $permises, true)) {
            $section = $permises[0];
        }

        $donnees = [
            'titre' => 'Mon compte',
            'section' => $section,
            'permises' => $permises,
        ];

        if ($voitArchives) {
            $donnees += app(SuperAdminArchiveController::class)->donnees($request);
        }

        if ($voitCorbeille) {
            $donnees['entreprises'] = $this->corbeille();
        }

        return view('superadmin.gouvernance.mon_compte', $donnees);
    }

    /** Les entreprises en corbeille, avec ce qu'elles emportent et le temps qui leur reste. */
    private function corbeille()
    {
        return Company::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get()
            ->map(function ($c) {
                $reste = Company::CORBEILLE_JOURS - $c->deleted_at->diffInDays(now());

                return [
                    'modele' => $c,
                    'ecritures' => EcritureComptable::withoutGlobalScopes()->where('company_id', $c->id)->count(),
                    'exercices' => ExerciceComptable::withoutGlobalScopes()->where('company_id', $c->id)->count(),
                    'jours_restants' => max(0, (int) $reste),
                    'expire_le' => $c->deleted_at->copy()->addDays(Company::CORBEILLE_JOURS),
                ];
            });
    }
}
