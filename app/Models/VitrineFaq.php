<?php

namespace App\Models;

/** 🌐 Question fréquente du site vitrine (trois langues ; le français sert si une traduction manque). */
class VitrineFaq extends Model
{
    protected $table = 'vitrine_faq';

    public $timestamps = true;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'ordre' => 'integer'];
    }

    /** Texte dans la langue demandée, sinon en français. */
    public function traduit(string $champ, string $langue): ?string
    {
        return $this->{$champ.'_'.$langue} ?: $this->{$champ.'_fr'};
    }
}
