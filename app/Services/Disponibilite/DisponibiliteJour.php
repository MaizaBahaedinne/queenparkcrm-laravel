<?php

namespace App\Services\Disponibilite;

use App\Models\Reservation;
use App\Models\Salle;
use App\Support\DetailsService;
use App\Support\Format;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Disponibilité d'un service à une date et un horaire (reprend l'ancien disponibilite.php, avec les heures).
 * Les réservations annulées et les pré-réservations expirées ne comptent pas ; les pré-réservations en cours comptent.
 *
 *  - salle       : de … à … ; une salle est prise si une réservation chevauche l'horaire (même règle que le nouveau contrat)
 *  - limousine   : heure de départ ; une seule voiture, deux courses doivent être espacées de l'écart de config (2 heures)
 *  - troupe / prestation : de … à … ; disponible tant qu'il reste un chanteur / artiste libre sur l'horaire
 *    (un artiste peut être dans les deux listes : on regarde les deux services ; une prestation n'a qu'une heure
 *    d'entrée, elle compte pour DUREE_PRESTATION minutes ; une troupe peut finir après minuit)
 *  - photographe : pas d'horaire ni de nombre maximum → on dit seulement s'il est déjà réservé ce jour
 */
class DisponibiliteJour
{
    public const SERVICES = [
        'salle' => ['Salles', 'bi-houses-fill'],
        'limousine' => ['Limousine', 'bi-car-front-fill'],
        'troupe' => ['Troupe', 'bi-music-note-beamed'],
        'prestation' => ['Prestation', 'bi-stars'],
        'photographe' => ['Photographe', 'bi-camera-fill'],
    ];

    /** Horaire proposé par défaut : [début, fin] (fin null = une seule heure ; null = pas d'horaire). */
    public const HORAIRES = [
        'salle' => ['19:00', '23:59'],
        'limousine' => ['18:00', null],
        'troupe' => ['21:00', '23:59'],
        'prestation' => ['21:00', '23:00'],
        'photographe' => null,
    ];

    /** Durée comptée pour une prestation déjà réservée (elle n'a qu'une heure d'entrée). */
    public const DUREE_PRESTATION = 120;

    /**
     * @return array{
     *     etat: 'libre'|'pris', titre: string, note: string, alerte: string,
     *     lignes: list<array{nom: string, libre: bool, etiquette: string, detail: string, salle: ?int}>,
     *     pre: Collection<int, Reservation>
     * }
     */
    public function verifier(string $service, string $date, ?string $debut = null, ?string $fin = null): array
    {
        [$debutDefaut, $finDefaut] = self::HORAIRES[$service] ?? [null, null];
        $debut = $debut ?: $debutDefaut;
        $fin = $fin ?: $finDefaut;

        $types = in_array($service, ['troupe', 'prestation'], true) ? ['troupe', 'prestation'] : [$service];
        $resas = Reservation::query()->when($service === 'salle', fn ($q) => $q->with('salle'))->whereIn('type_service', $types)->actives()->nonExpirees()
            ->whereDate('date_reservation', $date)->orderBy('heure_debut')->orderBy('id')->get();

        $resultat = match ($service) {
            'salle' => $this->salles($resas, $debut, $fin),
            'limousine' => $this->limousine($resas, $debut),
            'photographe' => $this->photographe($resas),
            default => $this->artistes($service, $resas, $debut, $fin),
        };

        return $resultat + ['pre' => $resas->where('type_service', $service)->filter->estPreContrat()->values()];
    }

    /** Même personne même si le nombre de musiciens change : « Saif Echem (5) » = « saif echem (8) ». */
    public static function cleArtiste(?string $nom): string
    {
        $nom = mb_strtolower(trim(html_entity_decode((string) $nom, ENT_QUOTES, 'UTF-8')));

        return trim((string) preg_replace(['/\s*\(\s*\d+\s*\)\s*$/u', '/\s+/u'], ['', ' '], $nom));
    }

    /** « 19:30 » ou « 19:30:00 » → minutes depuis minuit. */
    public static function minutes(?string $heure): int
    {
        [$h, $m] = array_map('intval', explode(':', substr((string) $heure, 0, 5)) + [0, 0]);

        return $h * 60 + $m;
    }

    /** Intervalle [début, fin[ en minutes ; une fin avant (ou égale à) le début passe minuit. */
    private static function intervalle(string $debut, string $fin): array
    {
        $d = self::minutes($debut);
        $f = self::minutes($fin);

        return [$d, $f <= $d ? $f + 1440 : $f];
    }

    private static function chevauche(array $a, array $b): bool
    {
        return $a[0] < $b[1] && $b[0] < $a[1];
    }

    /** Horaire occupé par une réservation de troupe ou de prestation. */
    private static function occupe(Reservation $r): array
    {
        $d = self::minutes($r->heure_debut);
        if ($r->type_service === 'prestation' || substr((string) $r->heure_fin, 0, 5) === substr((string) $r->heure_debut, 0, 5)) {
            return [$d, $d + self::DUREE_PRESTATION];
        }

        return self::intervalle((string) $r->heure_debut, (string) $r->heure_fin);
    }

    /** Uniquement des pré-réservations (aucun contrat officiel). */
    private static function quePre(Collection $rs): bool
    {
        return $rs->isNotEmpty() && $rs->every(fn (Reservation $r) => $r->estPreContrat());
    }

    private static function plage(Reservation $r): string
    {
        return $r->heure_fin && substr((string) $r->heure_fin, 0, 5) !== substr((string) $r->heure_debut, 0, 5)
            ? 'de '.Format::heure($r->heure_debut).' à '.Format::heure($r->heure_fin)
            : 'à '.Format::heure($r->heure_debut);
    }

    private function salles(Collection $resas, string $debut, string $fin): array
    {
        $voulu = [self::minutes($debut), self::minutes($fin)];
        $salles = Salle::where('active', true)->orderBy('id')->get(['id', 'nom']);
        $libres = 0;
        $lignes = [];
        foreach ($salles as $s) {
            $siennes = $resas->where('service_id', $s->id);
            // même règle que Disponibilite::conflit (une salle ne passe pas minuit)
            $genent = $siennes->filter(fn (Reservation $r) => self::chevauche($voulu, [self::minutes($r->heure_debut), self::minutes($r->heure_fin)]));
            $genent->isEmpty() && $libres++;
            $lignes[] = [
                'nom' => (string) $s->nom,
                'libre' => $genent->isEmpty(),
                'etiquette' => $genent->isNotEmpty() ? (self::quePre($genent) ? 'Pré-réservée' : 'Non disponible') : 'Disponible',
                'detail' => $siennes->map(fn (Reservation $r) => ($r->estPreContrat() ? 'pré-réservée ' : 'réservée ').self::plage($r))->join(', '),
                'salle' => (int) $s->id,
            ];
        }
        $pluriel = $libres > 1 ? 's' : '';

        return [
            'etat' => $libres ? 'libre' : 'pris',
            'titre' => $libres ? 'Disponible' : 'Non disponible',
            'note' => "{$libres} salle{$pluriel} libre{$pluriel} sur {$salles->count()} de ".Format::heure($debut).' à '.Format::heure($fin),
            'alerte' => '',
            'lignes' => $lignes,
        ];
    }

    private function limousine(Collection $resas, string $depart): array
    {
        $ecart = (int) config('queenpark.limousine.ecart_minutes');
        $voulu = self::minutes($depart);
        $genent = $resas->filter(fn (Reservation $r) => abs(self::minutes($r->heure_debut) - $voulu) < $ecart);
        $heures = intdiv($ecart, 60);

        return [
            'etat' => $genent->isEmpty() ? 'libre' : 'pris',
            'titre' => $genent->isEmpty() ? 'Disponible à '.Format::heure($depart) : 'Non disponible à '.Format::heure($depart),
            'note' => $genent->isNotEmpty()
                ? (self::quePre($genent) ? 'Pré-réservée' : 'Réservée').' à '.$genent->map(fn ($r) => Format::heure($r->heure_debut))->unique()->join(', ')." : il faut {$heures} heures d'écart entre deux courses."
                : ($resas->isNotEmpty() ? "Autre course ce jour : gardez {$heures} heures d'écart." : ''),
            'alerte' => '',
            'lignes' => $resas->map(fn (Reservation $r) => [
                'nom' => 'Départ à '.Format::heure($r->heure_debut),
                'libre' => false,
                'etiquette' => $r->estPreContrat() ? 'Pré-réservée' : 'Réservée',
                'detail' => '',
                'salle' => null,
            ])->values()->all(),
        ];
    }

    private function photographe(Collection $resas): array
    {
        $n = $resas->count();

        return [
            'etat' => $n ? 'pris' : 'libre',
            'titre' => $n ? (self::quePre($resas) ? 'Pré-réservé' : 'Déjà réservé') : 'Disponible',
            'note' => $n ? $n.' réservation'.($n > 1 ? 's' : '').' ce jour' : '',
            'alerte' => '',
            'lignes' => [],
        ];
    }

    private function artistes(string $service, Collection $resas, string $debut, string $fin): array
    {
        $voulu = self::intervalle($debut, $fin);
        $noms = $service === 'troupe'
            ? DB::table('chanteurs')->orderBy('nom_chanteur')->pluck('nom_chanteur')
            : DB::table('artistes')->orderBy('nom_artiste')->pluck('nom_artiste');
        $connus = $noms->mapWithKeys(fn ($n) => [self::cleArtiste($n) => true]);

        $pris = [];     // clé => réservations qui chevauchent l'horaire
        $ceJour = [];   // clé => toutes ses réservations du jour (pour le détail)
        $autres = [];   // réservés mais plus dans la liste
        $sansNom = collect();
        foreach ($resas as $r) {
            $d = DetailsService::depuis($r);
            $qui = $r->type_service === 'troupe' ? $d->chanteurs : array_filter([$d->artiste]);
            $gene = self::chevauche($voulu, self::occupe($r));
            foreach ($qui as $n) {
                $cle = self::cleArtiste($n);
                $ceJour[$cle] = ($ceJour[$cle] ?? collect())->push($r);
                if ($gene) {
                    $pris[$cle] = ($pris[$cle] ?? collect())->push($r);
                    if ($r->type_service === $service && ! isset($connus[$cle])) {
                        $autres[$cle] = $n;
                    }
                }
            }
            if (! $qui && $r->type_service === $service && $gene) {
                $sansNom->push($r);
            }
        }

        $detail = fn (string $cle) => isset($ceJour[$cle]) ? $ceJour[$cle]->map(fn ($r) => self::plage($r))->unique()->join(', ') : '';
        $occupes = [];
        $libres = [];
        foreach ($noms as $n) {
            $cle = self::cleArtiste($n);
            if (isset($pris[$cle])) {
                $occupes[] = ['nom' => (string) $n, 'libre' => false, 'etiquette' => self::quePre($pris[$cle]) ? 'Pré-réservé(e)' : 'Non disponible', 'detail' => $detail($cle), 'salle' => null];
            } else {
                $libres[] = ['nom' => (string) $n, 'libre' => true, 'etiquette' => 'Disponible', 'detail' => $detail($cle) !== '' ? 'aussi '.$detail($cle) : '', 'salle' => null];
            }
        }
        foreach ($autres as $cle => $n) {
            $occupes[] = ['nom' => $n, 'libre' => false, 'etiquette' => self::quePre($pris[$cle]) ? 'Pré-réservé(e)' : 'Non disponible', 'detail' => $detail($cle), 'salle' => null];
        }

        $mot = $service === 'troupe' ? 'chanteur' : 'artiste';
        $nb = count($libres);
        $alerte = '';
        if ($sansNom->isNotEmpty()) {
            $alerte = $sansNom->count().' réservation'.($sansNom->count() > 1 ? 's' : '')." sans {$mot} précisé sur cet horaire ("
                .$sansNom->map(fn ($r) => self::plage($r))->join(', ').') : vérifiez avant de confirmer.';
        }

        return [
            'etat' => $nb ? 'libre' : 'pris',
            'titre' => $nb ? 'Disponible' : 'Non disponible',
            'note' => $nb.' '.$mot.($nb > 1 ? 's libres' : ' libre').' sur '.$noms->count().' de '.Format::heure($debut).' à '.Format::heure($fin),
            'alerte' => $alerte,
            'lignes' => array_merge($occupes, $libres),
        ];
    }
}
