<?php

namespace App\Models;

/** 🌐 Réglage du site vitrine (connecteurs Google, Bing…) : une clé, une valeur. */
class VitrineReglage extends Model
{
    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
