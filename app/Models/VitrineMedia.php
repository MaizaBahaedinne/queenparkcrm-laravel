<?php

namespace App\Models;

use App\Support\VideoSociale;

/**
 * 🌐 Photo ou vidéo d'une page du site vitrine : cible « artiste-12 », « photographe » ou « limousine ».
 * Photo : fichier dans public/uploads/vitrine. Vidéo : lien Instagram, TikTok, Facebook ou YouTube, lue dans la page.
 */
class VitrineMedia extends Model
{
    public $timestamps = true;

    protected $table = 'vitrine_medias';

    protected function casts(): array
    {
        return ['ordre' => 'integer'];
    }

    public function estVideo(): bool
    {
        return $this->type === 'video';
    }

    public function urlPhoto(): ?string
    {
        return $this->fichier ? asset(VitrinePhoto::DOSSIER.'/'.basename($this->fichier)) : null;
    }

    /** @return array{reseau: string, id: string, embed: string, vertical: bool, lien: string}|null */
    public function video(): ?array
    {
        return $this->estVideo() ? VideoSociale::analyser((string) $this->url) : null;
    }

    public function legende(string $langue): ?string
    {
        return $this->{'legende_'.$langue} ?: $this->legende_fr;
    }
}
