<?php

namespace App\Services\Abonnements;

use App\Mail\AvisAbonnementMail;
use App\Models\Abonnement;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Informe le client d'un changement sur son abonnement : notification interne
 * (la cloche de ComptaFlow) dans son entreprise, et courriel quand l'envoi de
 * mails est configuré.
 *
 * Destinataires : pour une entreprise indépendante, ses utilisateurs ; pour un
 * cabinet, le gérant et les membres du cabinet (c'est lui qui renouvelle).
 */
class AvisAbonnement
{
    public function informer(Abonnement $abonnement, string $titre, string $texte, string $type = 'info'): int
    {
        try {
            [$destinataires, $companyId] = $this->destinataires($abonnement);
        } catch (\Throwable $e) {
            Log::warning('Avis d\'abonnement : destinataires introuvables (' . $e->getMessage() . ')');

            return 0;
        }

        foreach ($destinataires as $user) {
            try {
                InternalNotification::create([
                    'sender_id' => Auth::id() ?: $user->id,
                    'receiver_id' => $user->id,
                    'title' => $titre,
                    'message' => $texte,
                    'type' => $type,
                    'is_read' => false,
                    'company_id' => $companyId,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Avis d\'abonnement non enregistré : ' . $e->getMessage());
            }
        }

        if (self::mailsConfigures()) {
            $nom = $abonnement->nomTitulaire();
            foreach ($destinataires->pluck('email_adresse')->filter()->unique() as $email) {
                try {
                    Mail::to($email)->send(new AvisAbonnementMail($titre, $texte, $nom));
                } catch (\Throwable $e) {
                    Log::warning('Avis d\'abonnement : courriel non envoyé à ' . $email . ' (' . $e->getMessage() . ')');
                }
            }
        }

        return $destinataires->count();
    }

    /** L'envoi est-il configuré ? (pas le pilote « log », un expéditeur renseigné) */
    public static function mailsConfigures(): bool
    {
        $pilote = config('mail.default');

        return $pilote && !in_array($pilote, ['log', 'null'], true) && filled(config('mail.from.address'));
    }

    /** @return array{0: \Illuminate\Support\Collection<int, User>, 1: ?int} */
    private function destinataires(Abonnement $abonnement): array
    {
        if ($abonnement->estCabinet()) {
            $cabinet = Cabinet::find($abonnement->cabinet_id);
            $ids = $cabinet
                ? DB::table('cabinet_user')->where('cabinet_id', $cabinet->id)->pluck('user_id')->push($cabinet->user_id)
                : collect();

            return [User::whereIn('id', $ids->unique()->all())->where('role', '!=', 'super_admin')->get(), null];
        }

        $company = Company::find($abonnement->company_id);
        if (!$company) {
            return [collect(), null];
        }
        $ids = User::where('company_id', $company->id)->pluck('id')
            ->merge(DB::table('company_user')->where('company_id', $company->id)->pluck('user_id'))
            ->push($company->user_id)->filter()->unique();

        return [User::whereIn('id', $ids->all())->where('role', '!=', 'super_admin')->get(), (int) $company->id];
    }
}
