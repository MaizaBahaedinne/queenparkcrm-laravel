<?php

namespace App\Models;

/** 🌐 En-tête (hero) d'une page du site vitrine : textes en trois langues, photo de fond, voile. Clé = la page. */
class VitrineHero extends Model
{
    protected $table = 'vitrine_heros';

    protected $primaryKey = 'page';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /** Texte écrit dans l'administration pour cette langue, sinon en français, sinon rien (texte par défaut). */
    public function traduit(string $champ, string $langue): ?string
    {
        $v = trim((string) ($this->{$champ.'_'.$langue} ?: $this->{$champ.'_fr'}));

        return $v !== '' ? $v : null;
    }

    public function urlPhoto(): ?string
    {
        return $this->photo ? asset(VitrinePhoto::DOSSIER.'/'.basename($this->photo)) : null;
    }
}
