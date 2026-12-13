<?php

namespace App\Services\Disponibilite;

use App\Models\Reservation;
use App\Models\Salle;
use App\Support\DetailsService;
use App\Support\Format;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Disponibilité d'un service à une date (reprend l'ancien disponibilite.php).
 * Les réservations annulées et les pré-réservations expirées ne comptent pas ; les pré-réservations en cours comptent.
 *
 *  - salle       : la réponse vaut pour la soirée (prise si elle finit après 19:00 ou passe minuit) ; les heures prises sont écrites
 *  - limousine   : une seule voiture ; une autre course reste possible avec l'écart de config (2 heures)
 *  - troupe / prestation : disponible tant qu'il reste un chanteur / artiste libre ce jour
 *    (un artiste peut être dans les deux listes : on regarde les deux services)
 *  - photographe : pas de nombre maximum → on dit seulement s'il est déjà réservé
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

    /** Heure à partir de laquelle une salle est « prise le soir ». */
    public const SOIREE = '19:00';

    /**
     * @return array{
     *     etat: 'libre'|'pris', titre: string, note: string, alerte: string,
     *     lignes: list<array{nom: string, libre: bool, etiquette: string, detail: string, salle: ?int}>,
     *     pre: Collection<int, Reservation>
     * }
     */
    public function verifier(string $service, string $date): array
    {
        $types = in_array($service, ['troupe', 'prestation'], true) ? ['troupe', 'prestation'] : [$service];
        $resas = Reservation::query()->whereIn('type_service', $types)->actives()->nonExpirees()
            ->whereDate('date_reservation', $date)->orderBy('heure_debut')->orderBy('id')->get();

        $resultat = match ($service) {
            'salle' => $this->salles($resas),
            'limousine' => $this->limousine($resas),
            'photographe' => $this->photographe($resas),
            default => $this->artistes($service, $resas),
        };

        return $resultat + ['pre' => $resas->where('type_service', $service)->filter->estPreContrat()->values()];
    }

    /** Même personne même si le nombre de musiciens change : « Saif Echem (5) » = « saif echem (8) ». */
    public static function cleArtiste(?string $nom): string
    {
        $nom = mb_strtolower(trim(html_entity_decode((string) $nom, ENT_QUOTES, 'UTF-8')));

        return trim((string) preg_replace(['/\s*\(\s*\d+\s*\)\s*$/u', '/\s+/u'], ['', ' '], $nom));
    }

    /** Uniquement des pré-réservations (aucun contrat officiel). */
    private static function quePre(Collection $rs): bool
    {
        return $rs->isNotEmpty() && $rs->every(fn (Reservation $r) => $r->estPreContrat());
    }

    private static function debut(Reservation $r): string
    {
        return substr((string) $r->heure_debut, 0, 5);
    }

    private static function heures(Collection $rs): string
    {
        return $rs->map(fn ($r) => self::debut($r))->filter(fn ($h) => $h !== '' && $h !== '00:00')->unique()->map(fn ($h) => Format::heure($h))->join(', ');
    }

    private function salles(Collection $resas): array
    {
        $salles = Salle::where('active', true)->orderBy('id')->get(['id', 'nom']);
        $libres = 0;
        $lignes = [];
        foreach ($salles as $s) {
            $siennes = $resas->where('service_id', $s->id);
            $soir = $siennes->filter(function (Reservation $r) {
                $debut = self::debut($r);
                $fin = substr((string) $r->heure_fin, 0, 5);

                return $fin > self::SOIREE || $fin <= $debut;
            });
            $soir->isEmpty() && $libres++;
            $lignes[] = [
                'nom' => (string) $s->nom,
                'libre' => $soir->isEmpty(),
                'etiquette' => $soir->isNotEmpty() ? (self::quePre($soir) ? 'Pré-réservée' : 'Non disponible') : ($siennes->isNotEmpty() ? 'Disponible le soir' : 'Disponible'),
                'detail' => $siennes->map(fn (Reservation $r) => ($r->estPreContrat() ? 'pré-réservée de ' : 'réservée de ').Format::heure($r->heure_debut).' à '.Format::heure($r->heure_fin))->join(', '),
                'salle' => (int) $s->id,
            ];
        }
        $pluriel = $libres > 1 ? 's' : '';

        return [
            'etat' => $libres ? 'libre' : 'pris',
            'titre' => $libres ? 'Disponible' : 'Non disponible',
            'note' => "{$libres} salle{$pluriel} libre{$pluriel} sur {$salles->count()} pour la soirée",
            'alerte' => '',
            'lignes' => $lignes,
        ];
    }

    private function limousine(Collection $resas): array
    {
        $ecart = intdiv((int) config('queenpark.limousine.ecart_minutes'), 60);

        return [
            'etat' => $resas->isEmpty() ? 'libre' : 'pris',
            'titre' => $resas->isEmpty() ? 'Disponible' : (self::quePre($resas) ? 'Pré-réservée à ' : 'Déjà réservée à ').self::heures($resas),
            'note' => $resas->isEmpty() ? '' : "Une autre course reste possible avec {$ecart} heures d'écart.",
            'alerte' => '',
            'lignes' => $resas->map(fn (Reservation $r) => [
                'nom' => 'Départ à '.Format::heure($r->heure_debut), 'libre' => false,
                'etiquette' => $r->estPreContrat() ? 'Pré-réservée' : 'Réservée', 'detail' => '', 'salle' => null,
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

    private function artistes(string $service, Collection $resas): array
    {
        $noms = $service === 'troupe'
            ? DB::table('chanteurs')->orderBy('nom_chanteur')->pluck('nom_chanteur')
            : DB::table('artistes')->orderBy('nom_artiste')->pluck('nom_artiste');
        $connus = $noms->mapWithKeys(fn ($n) => [self::cleArtiste($n) => true]);

        $pris = [];     // clé => réservations
        $autres = [];   // réservés ce jour mais plus dans la liste
        $sansNom = collect();
        foreach ($resas as $r) {
            $d = DetailsService::depuis($r);
            $qui = $r->type_service === 'troupe' ? $d->chanteurs : array_filter([$d->artiste]);
            foreach ($qui as $n) {
                $cle = self::cleArtiste($n);
                $pris[$cle] = ($pris[$cle] ?? collect())->push($r);
                if ($r->type_service === $service && ! isset($connus[$cle])) {
                    $autres[$cle] = $n;
                }
            }
            if (! $qui && $r->type_service === $service) {
                $sansNom->push($r);
            }
        }

        $occupes = [];
        $libres = [];
        $ligne = fn (string $nom, ?Collection $rs) => $rs
            ? ['nom' => $nom, 'libre' => false, 'etiquette' => self::quePre($rs) ? 'Pré-réservé(e)' : 'Non disponible', 'detail' => ($h = self::heures($rs)) !== '' ? 'à '.$h : '', 'salle' => null]
            : ['nom' => $nom, 'libre' => true, 'etiquette' => 'Disponible', 'detail' => '', 'salle' => null];
        foreach ($noms as $n) {
            $rs = $pris[self::cleArtiste($n)] ?? null;
            if ($rs) {
                $occupes[] = $ligne((string) $n, $rs);
            } else {
                $libres[] = $ligne((string) $n, null);
            }
        }
        foreach ($autres as $cle => $n) {
            $occupes[] = $ligne($n, $pris[$cle]);
        }

        $mot = $service === 'troupe' ? 'chanteur' : 'artiste';
        $nb = count($libres);
        $alerte = '';
        if ($sansNom->isNotEmpty()) {
            $alerte = $sansNom->count().' réservation'.($sansNom->count() > 1 ? 's' : '')." sans {$mot} précisé"
                .(($h = self::heures($sansNom)) !== '' ? " (à {$h})" : '').' : vérifiez avant de confirmer.';
        }

        return [
            'etat' => $nb ? 'libre' : 'pris',
            'titre' => $nb ? 'Disponible' : 'Non disponible',
            'note' => $nb.' '.$mot.($nb > 1 ? 's libres' : ' libre').' sur '.$noms->count(),
            'alerte' => $alerte,
            'lignes' => array_merge($occupes, $libres),
        ];
    }
}
