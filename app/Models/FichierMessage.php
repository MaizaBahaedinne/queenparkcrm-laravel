<?php

namespace App\Models;

/**
 * Photo ou vidéo envoyée par le client avec un message (table clients_messages_fichiers).
 * Le fichier est gardé tel quel (même qualité) ; `apercu` = petite image JPEG pour les photos.
 * Seuls les fichiers « lie » (rattachés à un message) sont montrés.
 */
class FichierMessage extends Model
{
    protected $table = 'clients_messages_fichiers';

    protected function casts(): array
    {
        return ['taille' => 'integer', 'duree' => 'float', 'date_creation' => 'datetime'];
    }

    public function tailleLisible(): string
    {
        $o = (float) $this->taille;

        return match (true) {
            $o >= 1073741824 => number_format($o / 1073741824, 2, ',', ' ').' Go',
            $o >= 1048576 => number_format($o / 1048576, 1, ',', ' ').' Mo',
            default => number_format($o / 1024, 0, ',', ' ').' Ko',
        };
    }

    public function dureeLisible(): string
    {
        if ($this->duree === null) {
            return '';
        }
        $s = (int) round($this->duree);

        return sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }
}
