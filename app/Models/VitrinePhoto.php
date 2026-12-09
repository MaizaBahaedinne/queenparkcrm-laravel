<?php

namespace App\Models;

/** 🌐 Photo du site vitrine : d'une salle, ou de la galerie générale (id_salle vide). Fichier dans public/uploads/vitrine. */
class VitrinePhoto extends Model
{
    public $timestamps = true;

    public const DOSSIER = 'uploads/vitrine';

    protected function casts(): array
    {
        return ['ordre' => 'integer'];
    }

    public function url(): string
    {
        return asset(self::DOSSIER.'/'.basename($this->fichier));
    }

    public function legende(string $langue): ?string
    {
        return $this->{'legende_'.$langue} ?: $this->legende_fr;
    }
}
