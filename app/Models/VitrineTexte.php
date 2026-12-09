<?php

namespace App\Models;

/** 🌐 Texte du site vitrine modifiable dans l'administration (une clé, trois langues). */
class VitrineTexte extends Model
{
    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public const UPDATED_AT = 'updated_at';
}
