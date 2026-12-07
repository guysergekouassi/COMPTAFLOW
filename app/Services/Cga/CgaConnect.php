<?php

namespace App\Services\Cga;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * La liaison avec CGA Connect.
 *
 * CGA demande un lien de connexion pour un utilisateur (API, avec sa clé),
 * puis y envoie la personne : le lien, signé et valable quelques minutes,
 * ouvre sa session ComptaFlow sans mot de passe.
 *
 * Le super administrateur garde la main : il génère la clé (montrée une seule
 * fois), retire la liaison — plus aucun lien n'est délivré ni accepté, même
 * déjà émis —, la réactive, la teste, et suit le journal.
 */
class CgaConnect
{
    /** Durée de validité d'un lien de connexion. */
    public const DUREE_LIEN_MINUTES = 5;

    public static function disponible(): bool
    {
        // La page et les routes ne doivent pas tomber tant que la migration
        // n'est pas jouée sur le serveur.
        return Schema::hasTable('cga_connexions') && Schema::hasTable('cga_journal');
    }

    /** L'état de la liaison (null : jamais configurée). */
    public static function etat(): ?object
    {
        return self::disponible() ? DB::table('cga_connexions')->orderBy('id')->first() : null;
    }

    public static function active(): bool
    {
        $etat = self::etat();

        return $etat && $etat->actif && $etat->cle_hash;
    }

    /** Crée (ou remplace) la clé et active la liaison. Renvoie la clé en clair, à transmettre à CGA. */
    public static function genererCle(): string
    {
        $cle = 'cga_' . Str::random(48);
        $valeurs = [
            'cle_hash' => hash('sha256', $cle),
            'cle_fin' => substr($cle, -4),
            'actif' => true,
            'activee_le' => now(),
            'retiree_le' => null,
            'updated_at' => now(),
        ];

        $etat = self::etat();
        $etat
            ? DB::table('cga_connexions')->where('id', $etat->id)->update($valeurs)
            : DB::table('cga_connexions')->insert($valeurs + ['created_at' => now()]);

        self::journaliser('cle_generee', null, 'Clé …' . $valeurs['cle_fin']);

        return $cle;
    }

    public static function retirer(): void
    {
        DB::table('cga_connexions')->update(['actif' => false, 'retiree_le' => now(), 'updated_at' => now()]);
        self::journaliser('retrait');
    }

    /** Réactive avec la clé existante ; false s'il n'y en a pas encore. */
    public static function reactiver(): bool
    {
        $etat = self::etat();
        if (!$etat || !$etat->cle_hash) {
            return false;
        }
        DB::table('cga_connexions')->where('id', $etat->id)
            ->update(['actif' => true, 'activee_le' => now(), 'retiree_le' => null, 'updated_at' => now()]);
        self::journaliser('reactivation');

        return true;
    }

    public static function cleValide(?string $cle): bool
    {
        $etat = self::etat();

        return $cle !== null && $cle !== '' && $etat && $etat->cle_hash
            && hash_equals($etat->cle_hash, hash('sha256', $cle));
    }

    /** La clé présentée par CGA : en-tête X-CGA-Key, ou « Authorization: Bearer ». */
    public static function cleDeLaRequete(Request $request): ?string
    {
        return $request->header('X-CGA-Key') ?: $request->bearerToken();
    }

    /** Peut-on ouvrir une session pour ce compte ? Renvoie le motif du refus, ou null. */
    public static function refus(?User $user): ?string
    {
        if (!$user) {
            return 'Utilisateur introuvable.';
        }
        if (!$user->is_active) {
            return 'Votre compte a été désactivé. Contactez l\'administrateur.';
        }
        // Un accès d'administration de la plateforme ne s'ouvre jamais depuis une application tierce.
        if ($user->isSuperAdmin()) {
            return 'Ce compte ne peut pas être ouvert par CGA Connect.';
        }
        if ($user->company && $user->company->is_blocked) {
            return 'Votre entreprise est actuellement bloquée pour cause d’abonnement impayé.';
        }

        return null;
    }

    /** @return array{url: string, expire_le: Carbon} */
    public static function lien(int $userId): array
    {
        $expire = now()->addMinutes(self::DUREE_LIEN_MINUTES);

        return ['url' => URL::temporarySignedRoute('cga.connect', $expire, ['userId' => $userId]), 'expire_le' => $expire];
    }

    public static function marquerUtilisation(): void
    {
        DB::table('cga_connexions')->update(['derniere_utilisation' => now()]);
    }

    public static function journaliser(string $evenement, ?int $userId = null, ?string $detail = null): void
    {
        if (!self::disponible()) {
            return;
        }
        DB::table('cga_journal')->insert([
            'user_id' => $userId,
            'evenement' => $evenement,
            'detail' => $detail !== null ? mb_substr($detail, 0, 255) : null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
