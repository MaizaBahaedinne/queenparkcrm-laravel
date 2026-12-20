<?php

namespace App\Models;

/** 🌐 Photo d'un article du blog (mariage réel). Fichier dans le dossier des photos du site. */
class VitrineArticlePhoto extends Model
{
    public $timestamps = true;

    protected $guarded = ['id'];

    public function url(): string
    {
        return asset(VitrinePhoto::DOSSIER.'/'.basename($this->fichier));
    }
}
