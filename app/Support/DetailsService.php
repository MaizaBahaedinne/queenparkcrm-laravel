<?php

namespace App\Support;

use App\Models\Reservation;

/**
 * Détails d'un service lié (troupe, artiste, photographe), rangés dans `reservations.options_choisies` (JSON)
 * avec les mêmes clés que l'ancienne application :
 *   troupe      { nom_troupe, lieu_evenement, musiciens, chanteurs: [] }
 *   prestation  { artiste, lieu_evenement }
 *   photographe { pack, lieu_evenement }
 */
final class DetailsService
{
    /** @param list<string> $chanteurs */
    public function __construct(
        public string $type,
        public string $lieu = '',
        public ?int $musiciens = null,
        public array $chanteurs = [],
        public string $artiste = '',
        public string $pack = '',
    ) {}

    public static function depuis(Reservation $r): self
    {
        $o = json_decode((string) $r->options_choisies, true);
        $o = is_array($o) ? $o : [];
        $texte = fn ($v) => is_scalar($v) ? trim((string) $v) : '';
        $musiciens = (int) preg_replace('/\D+/', '', $texte($o['musiciens'] ?? ''));
        $chanteurs = $o['chanteurs'] ?? [];

        return new self(
            type: (string) $r->type_service,
            lieu: $texte($o['lieu_evenement'] ?? ''),
            musiciens: $musiciens > 0 ? $musiciens : null,
            chanteurs: array_values(array_filter(array_map($texte, is_array($chanteurs) ? $chanteurs : [$chanteurs]))),
            artiste: $texte($o['artiste'] ?? ''),
            pack: $texte($o['pack'] ?? $o['nom_pack'] ?? ''),
        );
    }

    /** JSON enregistré dans options_choisies. */
    public function json(): string
    {
        $donnees = match ($this->type) {
            'troupe' => [
                'nom_troupe' => (string) config('queenpark.services_lies.troupe.nom_troupe'),
                'lieu_evenement' => $this->lieu,
                'musiciens' => $this->musiciens !== null ? (string) $this->musiciens : '',
                'chanteurs' => array_values($this->chanteurs),
            ],
            'prestation' => ['artiste' => $this->artiste, 'lieu_evenement' => $this->lieu],
            'photographe' => ['pack' => $this->pack, 'lieu_evenement' => $this->lieu],
            default => [],
        };

        return json_encode($donnees, JSON_UNESCAPED_UNICODE);
    }

    /** Ce qui identifie la réservation : « 8 musiciens · Zahra + Adel », « Artiste X », « Pack Gold ». */
    public function resume(): string
    {
        return match ($this->type) {
            'troupe' => trim(($this->musiciens ? $this->musiciens.' musiciens' : 'Troupe')
                .($this->chanteurs ? ' · '.implode(' + ', $this->chanteurs) : ' · instrumental')),
            'prestation' => $this->artiste ?: 'Artiste à préciser',
            'photographe' => $this->pack ?: 'Pack à préciser',
            default => '',
        };
    }

    /** Lieu affiché : celui saisi, sinon la salle du contrat, sinon Queen Park. */
    public function lieuAffiche(?Reservation $contrat): string
    {
        return $this->lieu ?: ($contrat?->salle?->nom ?: 'Queen Park');
    }
}
