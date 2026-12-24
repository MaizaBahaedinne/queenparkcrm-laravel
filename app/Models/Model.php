<?php

namespace App\Models;

use App\Support\NomPropre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * Base des modèles Queen Park : les tables historiques n'ont pas de colonnes created_at / updated_at.
 */
abstract class Model extends EloquentModel
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    /**
     * Colonnes qui contiennent des noms de personnes : la première lettre de chaque mot est mise en majuscule
     * à chaque enregistrement (voir NomPropre), quoi que l'on tape dans les formulaires.
     *
     * @var list<string>
     */
    protected array $nomsPropres = [];

    protected static function boot(): void
    {
        parent::boot();
        static::saving(function (self $m) {
            foreach ($m->nomsPropres as $colonne) {
                $valeur = $m->getAttributes()[$colonne] ?? null;
                if (is_string($valeur) && $m->isDirty($colonne)) {
                    $m->setAttribute($colonne, NomPropre::majuscules($valeur));
                }
            }
        });
    }
}
