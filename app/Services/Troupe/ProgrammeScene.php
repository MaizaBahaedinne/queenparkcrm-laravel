<?php

namespace App\Services\Troupe;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Support\DetailsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Programme de scène d'une soirée de la troupe (table programmes_scene) : passages des chanteurs, de l'artiste,
 * de l'extra (45 min par défaut) et pauses techniques (15 min par défaut). Les heures se suivent à partir du début.
 */
class ProgrammeScene
{
    /** type => [libellé, icône, durée par défaut en minutes] */
    public const TYPES = [
        'entree' => ['Entrée', 'bi-door-open', 45],
        'chanteur' => ['Chanteur', 'bi-mic-fill', 45],
        'artiste' => ['Artiste', 'bi-person-video3', 45],
        'extra' => ['Extra', 'bi-stars', 45],
        'pause' => ['Pause technique', 'bi-pause-circle', 15],
        'cloture' => ['Clôture', 'bi-flag', 15],
    ];

    /** Blocs sans nom (pas de personne sur scène à indiquer). */
    public const SANS_NOM = ['entree', 'pause', 'cloture'];

    public static function sansNom(string $type): bool
    {
        return in_array($type, self::SANS_NOM, true);
    }

    public const MAX_LIGNES = 30;

    /** Lignes enregistrées, dans l'ordre. */
    public function lignes(Reservation $r): Collection
    {
        return DB::table('programmes_scene')->where('id_reservation', $r->id)->orderBy('ordre')->get();
    }

    /**
     * Programmes de plusieurs réservations (cartes du planning). Clé : id de la réservation.
     *
     * @param  iterable<int>  $ids
     * @return Collection<int, Collection<int, object>>
     */
    public function pour(iterable $ids): Collection
    {
        $ids = collect($ids)->filter()->unique()->values();

        return $ids->isEmpty() ? collect()
            : DB::table('programmes_scene')->whereIn('id_reservation', $ids)->orderBy('ordre')->get()->groupBy('id_reservation');
    }

    /** Heure de début proposée : le début de la soirée, sinon 21:00. */
    public static function debutSoiree(Reservation $r): string
    {
        $h = substr((string) $r->heure_debut, 0, 5);

        return preg_match('/^\d{2}:\d{2}$/', $h) && $h !== '00:00' ? $h : '21:00';
    }

    /**
     * Proposition : l'entrée (45 min), chaque chanteur de la soirée, puis l'extra, avec une pause technique entre deux
     * passages, et la clôture (15 min) à la fin.
     *
     * @return list<array{type: string, nom: string, duree: int}>
     */
    public function proposition(Reservation $r, string $extra = ''): array
    {
        $passages = collect(DetailsService::depuis($r)->chanteurs)->map(fn ($n) => ['type' => 'chanteur', 'nom' => (string) $n]);
        if (trim($extra) !== '') {
            $passages->push(['type' => 'extra', 'nom' => trim($extra)]);
        }
        if ($passages->isEmpty()) {
            $passages->push(['type' => 'chanteur', 'nom' => '']);
        }
        $lignes = [['type' => 'entree', 'nom' => '', 'duree' => self::TYPES['entree'][2]]];
        foreach ($passages->values() as $i => $p) {
            if ($i > 0) {
                $lignes[] = ['type' => 'pause', 'nom' => '', 'duree' => self::TYPES['pause'][2]];
            }
            $lignes[] = $p + ['duree' => self::TYPES[$p['type']][2]];
        }
        $lignes[] = ['type' => 'cloture', 'nom' => '', 'duree' => self::TYPES['cloture'][2]];

        return $lignes;
    }

    /**
     * Heure de chaque ligne : la première au début choisi, les suivantes à la fin de la précédente.
     *
     * @param  list<array{type?: string, nom?: ?string, duree?: mixed}>  $lignes
     * @return list<array{type: string, nom: string, duree: int, debut: string, fin: string}>
     */
    public static function horaires(string $debut, array $lignes): array
    {
        $minutes = preg_match('/^(\d{1,2}):(\d{2})/', $debut, $m) ? ((int) $m[1]) * 60 + (int) $m[2] : 21 * 60;
        $res = [];
        foreach (array_values($lignes) as $l) {
            $type = isset(self::TYPES[$l['type'] ?? '']) ? $l['type'] : 'chanteur';
            $duree = max(5, min(240, (int) ($l['duree'] ?? self::TYPES[$type][2])));
            $res[] = ['type' => $type, 'nom' => trim((string) ($l['nom'] ?? '')), 'duree' => $duree,
                'debut' => self::hhmm($minutes), 'fin' => self::hhmm($minutes + $duree)];
            $minutes += $duree;
        }

        return $res;
    }

    private static function hhmm(int $minutes): string
    {
        $minutes = (($minutes % 1440) + 1440) % 1440;

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Enregistre le programme (remplace l'ancien). Une liste vide efface le programme.
     *
     * @param  list<array{type?: string, nom?: ?string, duree?: mixed}>  $lignes
     */
    public function enregistrer(Reservation $r, string $debut, array $lignes, Utilisateur $par): void
    {
        if ($r->type_service !== 'troupe') {
            throw new RegleMetier('Le programme de scène concerne seulement la troupe.');
        }
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $debut)) {
            throw new RegleMetier("Indiquez l'heure de début (HH:MM).", 'debutProgramme');
        }
        if (count($lignes) > self::MAX_LIGNES) {
            throw new RegleMetier('Pas plus de '.self::MAX_LIGNES.' passages.');
        }
        foreach ($lignes as $l) {
            if (! isset(self::TYPES[$l['type'] ?? ''])) {
                throw new RegleMetier('Type de passage inconnu.');
            }
            if (! self::sansNom((string) ($l['type'] ?? '')) && trim((string) ($l['nom'] ?? '')) === '') {
                throw new RegleMetier('Indiquez le nom de chaque chanteur, artiste ou extra.');
            }
        }
        $horaires = self::horaires($debut, $lignes);
        $par = mb_substr($par->nom ?: $par->email, 0, 100);

        DB::transaction(function () use ($r, $horaires, $par) {
            DB::table('programmes_scene')->where('id_reservation', $r->id)->delete();
            DB::table('programmes_scene')->insert(array_map(fn ($l, $i) => [
                'id_reservation' => $r->id, 'ordre' => $i, 'type' => $l['type'], 'nom' => self::sansNom($l['type']) ? null : mb_substr($l['nom'], 0, 120),
                'heure_debut' => $l['debut'].':00', 'duree' => $l['duree'], 'modifie_par' => $par, 'modifie_le' => now(),
            ], $horaires, array_keys($horaires)));
        });
    }
}
