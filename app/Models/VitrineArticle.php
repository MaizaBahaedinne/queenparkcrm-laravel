<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * 🌐 Article du blog du site vitrine. Le français est obligatoire ; une autre langue n'est publiée que si son titre
 * et son texte sont écrits (pas de page en double pour Google).
 */
class VitrineArticle extends Model
{
    public $timestamps = true;

    protected $guarded = ['id'];

    public const TYPES = ['guide' => 'Guide pratique', 'mariage_reel' => 'Mariage réel', 'actualite' => 'Actualité'];

    protected function casts(): array
    {
        return ['publie' => 'boolean', 'publie_le' => 'datetime'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VitrineArticlePhoto::class, 'id_article')->orderBy('ordre')->orderBy('id');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class, 'id_salle');
    }

    /** Articles en ligne : publiés, à une date passée. */
    public function scopeEnLigne(Builder $q): Builder
    {
        return $q->where('publie', true)->whereNotNull('publie_le')->where('publie_le', '<=', now());
    }

    public function estEnLigne(): bool
    {
        return $this->publie && $this->publie_le && $this->publie_le->lte(now());
    }

    /** L'article est écrit dans cette langue (titre et texte). */
    public function aLaLangue(string $langue): bool
    {
        return trim((string) $this->{'titre_'.$langue}) !== '' && trim((string) $this->{'contenu_'.$langue}) !== '';
    }

    /** @return list<string> langues dans lesquelles l'article existe */
    public function langues(): array
    {
        return array_values(array_filter(['fr', 'ar', 'en'], fn ($l) => $this->aLaLangue($l)));
    }

    public function texte(string $champ, string $langue): string
    {
        return (string) ($this->aLaLangue($langue) ? $this->{$champ.'_'.$langue} : $this->{$champ.'_fr'});
    }

    /** Résumé, ou à défaut le début du texte. */
    public function resume(string $langue): string
    {
        return $this->texte('resume', $langue) ?: Str::limit(trim(preg_replace('/[#*_>\-\s]+/u', ' ', $this->texte('contenu', $langue))), 155);
    }

    /** Le texte en HTML : intertitres, gras, italique, listes, liens ; tout HTML écrit à la main est retiré. */
    public function html(string $langue): string
    {
        return Str::markdown($this->texte('contenu', $langue), ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 10]);
    }

    /** Temps de lecture en minutes (200 mots par minute). */
    public function minutes(string $langue): int
    {
        return max(1, (int) round(count(preg_split('/\s+/u', trim(strip_tags($this->texte('contenu', $langue))), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    }

    public function urlImage(): ?string
    {
        return $this->image ? asset(VitrinePhoto::DOSSIER.'/'.basename($this->image)) : null;
    }
}
