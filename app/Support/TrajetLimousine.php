<?php

namespace App\Support;

use App\Models\Reservation;
use App\Models\Salle;
use App\Services\Limousine\CalculItineraire;

/**
 * Trajet d'une limousine, rangé dans `reservations.options_choisies` (JSON) comme dans l'ancienne application :
 *   { voiture, destinations: ["nom|lat,lng", …], arrivee, a_retour, lieu_retour }
 * Un point est « nom » ou « nom|lat,lng » (localisation choisie sur la carte ou par le client).
 *
 * Depuis le calcul d'itinéraire, chaque lieu a aussi un type, une adresse, une ville et un gouvernorat :
 *   etapes_details: [{type, adresse, ville, gouvernorat}, …] (même ordre que destinations),
 *   arrivee_details: {type, adresse, ville, gouvernorat, coords}, retour_details: {…},
 *   heure_transfert: « 01:30 » (départ du retour des mariés), itineraire: {km, minutes, …} (dernier calcul).
 */
final class TrajetLimousine
{
    /**
     * @param  list<array{nom: string, coords: string, type?: string, adresse?: string, ville?: string, gouvernorat?: string}>  $etapes
     * @param  array{nom: string, coords: string, type?: string, adresse?: string, ville?: string, gouvernorat?: string}  $retour
     * @param  array{type?: string, adresse?: string, ville?: string, gouvernorat?: string, coords?: string}  $arriveeLieu
     * @param  array<string, mixed>|null  $itineraire
     */
    public function __construct(
        public string $voiture,
        public array $etapes,
        public string $arrivee,
        public bool $aRetour,
        public array $retour,
        public array $arriveeLieu = [],
        public string $heureTransfert = '',
        public ?array $itineraire = null,
    ) {}

    public const CHAMPS_LIEU = ['type', 'adresse', 'ville', 'gouvernorat'];

    /** Détails d'un lieu (type, adresse, ville, gouvernorat), nettoyés. */
    public static function lieu(mixed $valeur): array
    {
        $valeur = is_array($valeur) ? $valeur : [];
        $lieu = [];
        foreach (self::CHAMPS_LIEU as $champ) {
            $lieu[$champ] = mb_substr(trim((string) ($valeur[$champ] ?? '')), 0, 255);
        }

        return $lieu;
    }

    /** « Coiffeur / Coiffeuse — Rue de Marseille, La Marsa » */
    public static function libelle(array $lieu): string
    {
        $type = config('queenpark.limousine.types_lieux')[$lieu['type'] ?? ''] ?? '';
        $type = $type !== '' ? __($type) : '';
        $ou = implode(', ', array_filter([trim((string) ($lieu['adresse'] ?? '')), trim((string) ($lieu['ville'] ?? ''))]));

        return trim($type.($type !== '' && $ou !== '' ? ' — ' : '').$ou);
    }

    public static function depuis(Reservation $r): self
    {
        $o = json_decode((string) $r->options_choisies, true);
        $o = is_array($o) ? $o : [];

        $details = array_values((array) ($o['etapes_details'] ?? []));
        $arriveeLieu = self::lieu($o['arrivee_details'] ?? []);
        $coordsArrivee = preg_replace('/\s+/', '', (string) (($o['arrivee_details'] ?? [])['coords'] ?? ''));
        $arriveeLieu['coords'] = self::coordsValides($coordsArrivee) ? $coordsArrivee : '';

        return new self(
            voiture: (string) ($o['voiture'] ?? config('queenpark.limousine.voiture')),
            etapes: array_values(array_map(fn ($v, $i) => self::point($v) + self::lieu($details[$i] ?? []), $dest = array_values((array) ($o['destinations'] ?? [])), array_keys($dest))),
            arrivee: self::point($o['arrivee'] ?? '')['nom'],
            aRetour: ! empty($o['a_retour']),
            retour: self::point($o['lieu_retour'] ?? '') + self::lieu($o['retour_details'] ?? []),
            arriveeLieu: $arriveeLieu,
            heureTransfert: preg_match('/^\d{2}:\d{2}$/', (string) ($o['heure_transfert'] ?? '')) ? (string) $o['heure_transfert'] : '',
            itineraire: is_array($o['itineraire'] ?? null) ? $o['itineraire'] : null,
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

    /**
     * Lieu sans point sur la carte : sa zone géographique (ville, sinon gouvernorat), avec un lien Maps.
     *
     * @param  array<string, string>  $lieu
     * @return array{coords: string, niveau: string, zone: string, rayon: int, ville: string, gouvernorat: string, lien: string}|null
     */
    public static function zone(array $lieu): ?array
    {
        $z = app(CalculItineraire::class)->zone($lieu);

        if (! $z || $z['niveau'] === 'point') {
            return null;
        }
        $recherche = implode(', ', array_filter([$z['niveau'] === 'ville' ? $z['ville'] : '', $z['gouvernorat'], 'Tunisie']));

        return $z + ['lien' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($recherche)];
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
        $etapes = array_values(array_filter($this->etapes, fn ($e) => self::texte($e) !== ''));
        $donnees = [
            'voiture' => $this->voiture,
            'destinations' => array_map(fn ($e) => self::texte($e), $etapes),
            'arrivee' => $this->arrivee,
            'a_retour' => $this->aRetour ? 1 : 0,
            'lieu_retour' => $this->aRetour ? self::texte($this->retour) : '',
        ];
        $details = array_map(fn ($e) => self::lieu($e), $etapes);
        if (array_filter($details, fn ($d) => array_filter($d))) {
            $donnees['etapes_details'] = $details;
        }
        if (array_filter(self::lieu($this->arriveeLieu))) {
            $donnees['arrivee_details'] = self::lieu($this->arriveeLieu) + ['coords' => self::coordsValides($this->arriveeLieu['coords'] ?? '') ? $this->arriveeLieu['coords'] : ''];
        }
        if ($this->aRetour) {
            if (array_filter(self::lieu($this->retour))) {
                $donnees['retour_details'] = self::lieu($this->retour);
            }
            if ($this->heureTransfert !== '') {
                $donnees['heure_transfert'] = $this->heureTransfert;
            }
        }
        if ($this->itineraire) {
            $donnees['itineraire'] = $this->itineraire;
        }

        return json_encode($donnees, JSON_UNESCAPED_UNICODE);
    }

    /** Résumé lisible pour l'historique. */
    public function resume(): string
    {
        $etapes = implode(' → ', array_filter(array_column($this->etapes, 'nom')));

        return trim(($etapes ? $etapes.' → ' : '').($this->arrivee ?: 'Queen Park').($this->aRetour ? ' (retour'.($this->heureTransfert !== '' ? ' à '.$this->heureTransfert : '').' : '.($this->retour['nom'] ?: 'oui').')' : ''));
    }
}
