<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\Salle;

/**
 * Trajet d'une limousine, rangé dans `reservations.options_choisies` (JSON) comme dans l'ancienne application :
 *   { voiture, destinations: ["nom|lat,lng", …], arrivee, a_retour, lieu_retour }
 * Un point est « nom » ou « nom|lat,lng » (localisation choisie sur la carte ou par le client).
 */
final class TrajetLimousine
{
    /**
     * @param  list<array{nom: string, coords: string}>  $etapes
     * @param  array{nom: string, coords: string}  $retour
     */
    public function __construct(
        public string $voiture,
        public array $etapes,
        public string $arrivee,
        public bool $aRetour,
        public array $retour,
    ) {}

    public static function depuis(Reservation $r): self
    {
        $o = json_decode((string) $r->options_choisies, true);
        $o = is_array($o) ? $o : [];

        return new self(
            voiture: (string) ($o['voiture'] ?? config('queenpark.limousine.voiture')),
            etapes: array_values(array_map(fn ($v) => self::point($v), (array) ($o['destinations'] ?? []))),
            arrivee: self::point($o['arrivee'] ?? '')['nom'],
            aRetour: ! empty($o['a_retour']),
            retour: self::point($o['lieu_retour'] ?? ''),
        );
    }

    /** "lac 1|36.8,10.2" → ['nom' => 'lac 1', 'coords' => '36.8,10.2'] (coords vide si absente ou invalide) */
    public static function point(mixed $valeur): array
    {
        [$nom, $coords] = array_pad(explode('|', (string) $valeur, 2), 2, '');
        // anciens noms encodés plusieurs fois en HTML
        for ($i = 0; $i < 3 && str_contains($nom, '&'); $i++) {
            $nom = html_entity_decode($nom, ENT_QUOTES, 'UTF-8');
        }
        $coords = preg_replace('/\s+/', '', $coords);

        return ['nom' => trim($nom), 'coords' => self::coordsValides($coords) ? $coords : ''];
    }

    public static function coordsValides(?string $coords): bool
    {
        return (bool) preg_match('/^-?\d{1,3}(\.\d+)?,-?\d{1,3}(\.\d+)?$/', (string) $coords);
    }

    /** @param array{nom: string, coords: string} $point */
    public static function texte(array $point): string
    {
        $nom = trim($point['nom']);

        return $nom === '' ? '' : $nom.(self::coordsValides($point['coords'] ?? '') ? '|'.$point['coords'] : '');
    }

    public static function lien(?string $coords): ?string
    {
        return self::coordsValides($coords) ? 'https://www.google.com/maps?q='.$coords : null;
    }

    /** Arrivée dans une de nos salles (ou vide) → lien de Queen Park ; sinon rien (pas de localisation pour l'arrivée). */
    public function lienArrivee(): ?string
    {
        $nom = mb_strtolower(trim($this->arrivee));
        if ($nom === '' || str_contains($nom, 'queen park')
            || Salle::pluck('nom')->map(fn ($n) => mb_strtolower(trim($n)))->contains($nom)) {
            return config('queenpark.limousine.lien_queen_park');
        }

        return null;
    }

    /** JSON enregistré dans options_choisies. */
    public function json(): string
    {
        return json_encode([
            'voiture' => $this->voiture,
            'destinations' => array_values(array_filter(array_map(fn ($e) => self::texte($e), $this->etapes))),
            'arrivee' => $this->arrivee,
            'a_retour' => $this->aRetour ? 1 : 0,
            'lieu_retour' => $this->aRetour ? self::texte($this->retour) : '',
        ], JSON_UNESCAPED_UNICODE);
    }

    /** Résumé lisible pour l'historique. */
    public function resume(): string
    {
        $etapes = implode(' → ', array_filter(array_column($this->etapes, 'nom')));

        return trim(($etapes ? $etapes.' → ' : '').($this->arrivee ?: 'Queen Park').($this->aRetour ? ' (retour : '.($this->retour['nom'] ?: 'oui').')' : ''));
    }
}
