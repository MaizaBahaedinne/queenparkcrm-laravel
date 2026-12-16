<?php

namespace App\Models;

use App\Services\Vitrine\SiteVitrine;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 🌐 Page publique d'un artiste sur le site vitrine (style et description en fr / ar / en) ; ses photos et vidéos : VitrineMedia « artiste-{id} ». */
class VitrineArtiste extends Model
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'ordre' => 'integer'];
    }

    public function artiste(): BelongsTo
    {
        return $this->belongsTo(Artiste::class, 'id_artiste');
    }

    /** Clé de ses photos et vidéos dans vitrine_medias. */
    public function cible(): string
    {
        return 'artiste-'.$this->id_artiste;
    }

    /** Nom montré sur le site (majuscules, sans numéro de fichier). */
    public function nom(): string
    {
        return SiteVitrine::nomPropre($this->artiste?->nom);
    }

    /** Type de l'artiste (chanteur, animation…), réglé dans « Tarifs & artistes ». */
    public function type(): ?string
    {
        $t = $this->artiste?->type;

        return isset(Artiste::TYPES[$t]) ? $t : null;
    }

    /** Texte dans la langue demandée, sinon en français. */
    public function traduit(string $champ, string $langue): ?string
    {
        return $this->{$champ.'_'.$langue} ?: $this->{$champ.'_fr'};
    }
}
