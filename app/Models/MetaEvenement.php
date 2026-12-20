<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** 💬 Événement reçu de Meta (message, écho d'un message envoyé, commentaire), gardé jusqu'à son traitement. */
class MetaEvenement extends Model
{
    protected $table = 'meta_evenements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['donnees' => 'array'];
    }
}
