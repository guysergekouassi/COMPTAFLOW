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
}
