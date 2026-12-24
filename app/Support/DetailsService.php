<?php

namespace App\Support;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Reservation;

/**
 * Détails d'un service lié (troupe, artiste, photographe), rangés dans `reservations.options_choisies` (JSON)
 * avec les mêmes clés que l'ancienne application :
 *   troupe      { nom_troupe, lieu_evenement, musiciens, chanteurs: [] }
 *   prestation  { artiste, lieu_evenement }
 *   photographe { pack, lieu_evenement }
 *
 * Les noms (chanteurs, artiste, pack) reprennent l'orthographe de la liste des tarifs quand ils y figurent,
 * sans tenir compte des majuscules : « adel tlili » enregistré par l'ancienne application → « Adel Tlili ».
 * Sinon la fiche ne cochait pas le chanteur (ni ne choisissait l'artiste) et il se perdait à l'enregistrement.
 */
final class DetailsService
{
    /** @var array<string, array<string, string>> */
    private static array $officiels = [];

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
            chanteurs: array_values(array_unique(array_map(fn ($n) => self::officiel('chanteurs', $n), array_filter(array_map($texte, is_array($chanteurs) ? $chanteurs : [$chanteurs]))))),
            artiste: self::officiel('artistes', $texte($o['artiste'] ?? '')),
            pack: self::officiel('packs', $texte($o['pack'] ?? $o['nom_pack'] ?? '')),
        );
    }

    /** Le nom tel qu'il est écrit dans la liste des tarifs (même nom aux majuscules près), sinon tel quel. */
    private static function officiel(string $liste, string $nom): string
    {
        return $nom === '' ? '' : (self::officiels($liste)[mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $nom)))] ?? $nom);
    }

    /**
     * Nom en minuscules → nom de la liste des tarifs. Lu une fois par requête (réinitialisé quand la liste change).
     *
     * @return array<string, string>
     */
    public static function officiels(string $liste): array
    {
        [$modele, $colonne] = match ($liste) {
            'chanteurs' => [Chanteur::class, Chanteur::COLONNE_NOM],
            'artistes' => [Artiste::class, Artiste::COLONNE_NOM],
            default => [PackPhoto::class, PackPhoto::COLONNE_NOM],
        };
        if (! isset(self::$officiels[$liste])) {
            self::$officiels[$liste] = [];
            foreach ($modele::query()->pluck($colonne) as $n) {
                $n = trim((string) preg_replace('/\s+/u', ' ', (string) $n));
                if ($n !== '') {
                    self::$officiels[$liste][mb_strtolower($n)] = $n;
                }
            }
        }

        return self::$officiels[$liste];
    }

    /** À appeler quand la liste des chanteurs, artistes ou packs change. */
    public static function oublierOfficiels(): void
    {
        self::$officiels = [];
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
