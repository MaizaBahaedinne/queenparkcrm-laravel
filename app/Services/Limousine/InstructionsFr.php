<?php

namespace App\Services\Limousine;

/**
 * Instructions de conduite en français à partir des étapes d'un itinéraire OSRM
 * (le serveur OSRM ne renvoie que des manœuvres : type, direction, nom de la rue, sortie du rond-point).
 */
final class InstructionsFr
{
    private const DIRECTIONS = [
        'left' => 'à gauche', 'right' => 'à droite', 'slight left' => 'légèrement à gauche', 'slight right' => 'légèrement à droite',
        'sharp left' => 'franchement à gauche', 'sharp right' => 'franchement à droite', 'straight' => 'tout droit', 'uturn' => 'demi-tour',
    ];

    private const ORDINAUX = [1 => 'première', 2 => 'deuxième', 3 => 'troisième', 4 => 'quatrième', 5 => 'cinquième', 6 => 'sixième'];

    /**
     * @param  list<array<string, mixed>>  $etapes  routes[0].legs[0].steps d'OSRM
     * @return list<array{texte: string, rue: string, metres: int, icone: string, lat: float, lng: float}>
     */
    public static function depuisEtapes(array $etapes): array
    {
        $arabe = app()->getLocale() === 'ar'; // espace du chauffeur
        $liste = [];
        foreach ($etapes as $e) {
            $m = $e['maneuver'] ?? [];
            $loc = $m['location'] ?? [0, 0];
            $liste[] = [
                'texte' => $arabe ? InstructionsAr::texte($e) : self::texte($e), 'rue' => self::rue($e, $arabe),
                'metres' => (int) round((float) ($e['distance'] ?? 0)), // distance parcourue APRÈS cette manœuvre
                'icone' => self::icone((string) ($m['type'] ?? ''), (string) ($m['modifier'] ?? '')),
                'lat' => round((float) ($loc[1] ?? 0), 6), 'lng' => round((float) ($loc[0] ?? 0), 6),
            ];
        }

        // les manœuvres sans consigne (changement de nom sans nom, notifications) sont retirées
        return array_values(array_filter($liste, fn ($i) => $i['texte'] !== ''));
    }

    /** @param array<string, mixed> $e */
    public static function texte(array $e): string
    {
        $m = $e['maneuver'] ?? [];
        $type = (string) ($m['type'] ?? '');
        $dir = (string) ($m['modifier'] ?? '');
        $direction = self::DIRECTIONS[$dir] ?? '';
        $rue = self::rue($e);
        $sur = $rue !== '' ? ' sur '.$rue : '';
        $vers = $rue !== '' ? ' vers '.$rue : '';

        return match ($type) {
            'depart' => 'Partez'.($rue !== '' ? ' par '.$rue : ''),
            'arrive' => match ($dir) {
                'left' => 'Vous êtes arrivé : la destination est à gauche',
                'right' => 'Vous êtes arrivé : la destination est à droite',
                default => 'Vous êtes arrivé à destination',
            },
            'roundabout', 'rotary' => 'Au rond-point, prenez la '.(self::ORDINAUX[(int) ($m['exit'] ?? 0)] ?? '').' sortie'.$vers,
            'exit roundabout', 'exit rotary' => 'Sortez du rond-point'.$vers,
            'roundabout turn' => 'Au rond-point, tournez '.($direction ?: 'tout droit').$vers,
            'merge' => 'Rejoignez la voie'.($direction ? ' '.$direction : '').$vers,
            'on ramp' => 'Prenez la bretelle'.($direction ? ' '.$direction : '').$vers,
            'off ramp' => 'Prenez la sortie'.($direction ? ' '.$direction : '').$vers,
            'fork' => 'À l\'embranchement, restez '.($direction ?: 'tout droit').$vers,
            'end of road' => 'Au bout de la route, tournez '.($direction ?: 'tout droit').$vers,
            'new name' => $rue !== '' ? 'Continuez sur '.$rue : '',
            'continue' => $dir === 'uturn' ? 'Faites demi-tour'.$sur : 'Continuez '.($direction && $dir !== 'straight' ? $direction : 'tout droit').$sur,
            'turn' => $dir === 'uturn' ? 'Faites demi-tour'.$sur : ($dir === 'straight' ? 'Continuez tout droit'.$sur : 'Tournez '.$direction.$sur),
            'notification' => '',
            default => $direction ? 'Tournez '.$direction.$sur : ($rue !== '' ? 'Continuez sur '.$rue : ''),
        };
    }

    /** Nom de la rue : en lettres latines (ou en arabe) si la rue a les deux (« شارع الحبيب بورقيبة / Avenue Habib Bourguiba »). */
    public static function rue(array $e, bool $arabe = false): string
    {
        $nom = trim((string) ($e['name'] ?? ''));
        $ref = trim((string) ($e['ref'] ?? ''));
        if ($nom !== '' && preg_match('/\p{Arabic}/u', $nom)) {
            $choisi = collect(preg_split('/\s*[\/;]\s*/u', $nom))->first(fn ($p) => $p !== '' && (bool) preg_match('/\p{Arabic}/u', $p) === $arabe);
            $nom = $choisi ?? $nom;
        }

        return $nom !== '' ? $nom.($ref !== '' && ! str_contains($nom, $ref) ? ' ('.$ref.')' : '') : $ref;
    }

    /** Icône Bootstrap de la manœuvre. */
    private static function icone(string $type, string $dir): string
    {
        return match (true) {
            $type === 'arrive' => 'bi-geo-alt-fill',
            $type === 'depart' => 'bi-play-circle-fill',
            in_array($type, ['roundabout', 'rotary', 'roundabout turn', 'exit roundabout', 'exit rotary'], true) => 'bi-arrow-repeat',
            $dir === 'uturn' => 'bi-arrow-return-left',
            in_array($dir, ['left', 'sharp left'], true) => 'bi-arrow-left',
            in_array($dir, ['right', 'sharp right'], true) => 'bi-arrow-right',
            $dir === 'slight left' => 'bi-arrow-up-left',
            $dir === 'slight right' => 'bi-arrow-up-right',
            default => 'bi-arrow-up',
        };
    }
}
