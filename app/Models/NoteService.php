<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Note de l'administration pour un ou plusieurs services, affichée dans leur espace. */
class NoteService extends Model
{
    public $timestamps = true;

    protected $table = 'notes_services';

    /** Services qui peuvent recevoir une note : clé => [libellé, icône]. */
    public const SERVICES = [
        'salle' => ['Salle (serveurs)', 'bi-cup-straw'],
        'troupe' => ['Troupe', 'bi-music-note-beamed'],
        'limousine' => ['Limousine', 'bi-car-front'],
        'photographe' => ['Photographe', 'bi-camera'],
        'prestation' => ['Artistes', 'bi-mic'],
    ];

    public const IMPORTANCES = ['normale' => 'Normale', 'importante' => 'Importante', 'urgente' => 'Urgente'];

    protected function casts(): array
    {
        return ['epinglee' => 'boolean', 'visible_jusqu_au' => 'date'];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_auteur');
    }

    /** @return list<string> */
    public function listeServices(): array
    {
        return array_values(array_intersect(explode(',', (string) $this->services), array_keys(self::SERVICES)));
    }

    /** Encore affichée aujourd'hui. */
    public function scopeVisibles(Builder $q): void
    {
        $q->where(fn ($q) => $q->whereNull('visible_jusqu_au')->orWhereDate('visible_jusqu_au', '>=', today()));
    }

    /** @param  list<string>  $services */
    public function scopePour(Builder $q, array $services): void
    {
        $q->where(function ($q) use ($services) {
            foreach ($services as $s) {
                $q->orWhereRaw('FIND_IN_SET(?, services)', [$s]);
            }
            if ($services === []) {
                $q->whereRaw('1 = 0');
            }
        });
    }

    /** Épinglées, puis urgentes, importantes, puis les plus récentes. */
    public function scopeEnOrdre(Builder $q): void
    {
        $q->orderByDesc('epinglee')
            ->orderByRaw("CASE importance WHEN 'urgente' THEN 0 WHEN 'importante' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')->orderByDesc('id');
    }
}
