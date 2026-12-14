<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SectionAnalytique extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sections_analytiques';

    protected $fillable = [
        'axe_id',
        'code',
        'abrege',
        'libelle',
        'company_id'
    ];

    /**
     * La colonne `abrege` (migration du 07/12/2026) existe-t-elle ? Tant que la
     * base n'est pas mise à jour, l'abrégé est simplement ignoré à l'écriture
     * et vide à la lecture, au lieu de provoquer une erreur serveur.
     */
    public static function abregeDisponible(): bool
    {
        return \App\Support\SchemaDisponible::colonne('sections_analytiques', 'abrege');
    }

    protected static function booted(): void
    {
        static::saving(function (self $section) {
            if (!self::abregeDisponible()) {
                unset($section->attributes['abrege']);
            }
        });
    }

    public function axe()
    {
        return $this->belongsTo(AxeAnalytique::class, 'axe_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function ventilations()
    {
        return $this->hasMany(VentilationAnalytique::class, 'section_id');
    }

    public function getJsonDataAttribute()
    {
        return json_encode($this->only(['id', 'axe_id', 'code', 'abrege', 'libelle']));
    }

    /**
     * La clé sous laquelle un code de section se reconnaît d'un fichier à l'autre.
     *
     * Un code peut être fait de lettres (« BOUTI ») ou de chiffres (« 0101 »).
     * Les chiffres s'abîment en passant par Excel : « 0101 » revient « 101 »,
     * ou « 101.0 ». Pour un code entièrement numérique, on compare donc la
     * valeur sans zéros de tête ni décimale nulle ; un code avec des lettres se
     * compare tel quel, en majuscules et sans espaces.
     */
    public static function cleDeCorrespondance($code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $code));

        if (preg_match('/^\d+(\.0+)?$/', $code)) {
            $code = ltrim(preg_replace('/\.0+$/', '', $code), '0');

            return $code === '' ? '0' : $code;
        }

        return $code;
    }

    /** Le numéro est-il déjà pris dans cet axe (« 0101 » et « 101 » se valent) ? */
    public static function existeDansLAxe(int $companyId, $axeId, ?string $code, ?int $saufId = null): bool
    {
        $cle = self::cleDeCorrespondance($code);

        return self::where('company_id', $companyId)
            ->where('axe_id', $axeId)
            ->when($saufId, fn ($q) => $q->where('id', '!=', $saufId))
            ->pluck('code')
            ->contains(fn ($c) => self::cleDeCorrespondance($c) === $cle);
    }
}
