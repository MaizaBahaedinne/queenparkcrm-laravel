<?php

namespace App\Models;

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
}
