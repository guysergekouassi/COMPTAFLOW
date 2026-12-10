<?php

namespace App\Providers;

use App\Services\IA\ConfigurationIa;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Expose aux vues l'état de l'IA de l'entreprise courante :
 *  - $iaActive  : bool, l'IA est activée (menus grisés sinon) ;
 *  - $iaLibelle : libellé du modèle à afficher (pied du chat), ou null.
 */
class IaServiceProvider extends ServiceProvider
{
    public const VUES = [
        'components.sidebar',
        'components.navbar_horizontal',
        'excel_ia*',
        'admin.ia.*',
        'accounting.scan',
        'accounting.bulk_scan',
    ];

    public function boot(): void
    {
        View::composer(self::VUES, function ($view) {
            $etat = ['iaActive' => false, 'iaLibelle' => null];
            try {
                $companyId = auth()->check() ? ConfigurationIa::entrepriseCourante() : null;
                if ($companyId && ($modele = ConfigurationIa::pourEntreprise($companyId))) {
                    $etat = ['iaActive' => true, 'iaLibelle' => $modele['libelle']];
                }
            } catch (\Throwable $e) {
                // Tables absentes (migration non jouée) : l'IA reste désactivée.
            }
            $view->with($etat);
        });
    }
}
