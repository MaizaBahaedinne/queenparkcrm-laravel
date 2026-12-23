<?php

namespace App\Services\Tarifs;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 💰 Grille tarifaire des salles : le prix d'une salle à une date, pour une formule (Soirée, Réception…), options comprises.
 *  - la saison d'une date : celle dont une période contient la date (deux périodes se chevauchent : la plus courte gagne,
 *    ex. « Fêtes de fin d'année » du 20/12 au 31/12 à l'intérieur d'une « Basse saison » d'octobre à mars) ;
 *  - la formule d'un horaire : celle qui recouvre le plus l'horaire choisi (16:00 → 19:00 → Réception).
 */
class GrilleTarifaire
{
    /** Couleurs proposées pour les saisons (classes du badge). */
    public const COULEURS = [
        'violet' => 'bg-violet-100 text-violet-800 border-violet-200',
        'rouge' => 'bg-red-100 text-red-800 border-red-200',
        'orange' => 'bg-amber-100 text-amber-800 border-amber-200',
        'vert' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'bleu' => 'bg-sky-100 text-sky-800 border-sky-200',
        'gris' => 'bg-gray-100 text-gray-700 border-gray-200',
    ];

    /** Couleur d'un jour dans le calendrier annuel. */
    public const COULEURS_JOUR = [
        'violet' => 'bg-violet-300 text-violet-950',
        'rouge' => 'bg-red-300 text-red-950',
        'orange' => 'bg-amber-300 text-amber-950',
        'vert' => 'bg-emerald-300 text-emerald-950',
        'bleu' => 'bg-sky-300 text-sky-950',
        'gris' => 'bg-gray-300 text-gray-900',
    ];

    /**
     * Calendrier d'une année : la saison de chaque jour (même règle que saison() : la période la plus courte l'emporte).
     *
     * @return array<string, object> [Y-m-d => saison (id, nom, couleur)] ; un jour sans saison n'y est pas
     */
    public function calendrier(int $annee): array
    {
        $periodes = DB::table('tarif_periodes as p')->join('tarif_saisons as s', 's.id', '=', 'p.id_saison')
            ->whereDate('p.date_debut', '<=', "$annee-12-31")->whereDate('p.date_fin', '>=', "$annee-01-01")
            ->get(['s.id', 's.nom', 's.couleur', 'p.id as pid', 'p.date_debut', 'p.date_fin'])
            // la plus longue d'abord : les plus courtes passent ensuite par-dessus
            ->sortBy([fn ($a, $b) => (strtotime($b->date_fin) - strtotime($b->date_debut)) <=> (strtotime($a->date_fin) - strtotime($a->date_debut)), ['pid', 'asc']]);
        $jours = [];
        foreach ($periodes as $p) {
            $saison = (object) ['id' => $p->id, 'nom' => $p->nom, 'couleur' => $p->couleur];
            $j = max(strtotime($p->date_debut), strtotime("$annee-01-01"));
            $fin = min(strtotime($p->date_fin), strtotime("$annee-12-31"));
            for (; $j <= $fin; $j = strtotime('+1 day', $j)) {
                $jours[date('Y-m-d', $j)] = $saison;
            }
        }

        return $jours;
    }

    /** La saison d'une date (avec la période trouvée), ou null si aucune période ne la contient. */
    public function saison(string $date): ?object
    {
        return DB::table('tarif_periodes as p')->join('tarif_saisons as s', 's.id', '=', 'p.id_saison')
            ->whereDate('p.date_debut', '<=', $date)->whereDate('p.date_fin', '>=', $date)
            ->orderByRaw('DATEDIFF(p.date_fin, p.date_debut)')->orderByDesc('p.id')
            ->first(['s.id', 's.nom', 's.couleur', 'p.date_debut', 'p.date_fin']);
    }

    /** @return Collection<int, object> les formules, par heure de départ */
    public function formules(): Collection
    {
        return DB::table('tarif_formules')->orderBy('heure_debut')->orderBy('heure_fin')->orderBy('id')->get();
    }

    /** Étapes proposées pour une nouvelle formule, dans l'ordre. */
    public const ETAPES = ['Dîner', 'Début de soirée', 'Milieu de soirée', 'Fin de soirée'];

    /** Part de chaque étape proposée dans la durée de la formule. */
    private const PARTS = [0.3, 0.25, 0.25, 0.2];

    /**
     * Étapes (planning type) des formules, dans l'ordre. Clé : id de la formule.
     *
     * @return Collection<int, Collection<int, object>>
     */
    public function etapes(): Collection
    {
        return DB::table('tarif_formule_etapes')->orderBy('ordre')->orderBy('heure_debut')->get()->groupBy('id_formule');
    }

    /**
     * Proposition : dîner, début, milieu et fin de soirée qui se partagent l'horaire de la formule (arrondi à 5 min).
     *
     * @return list<array{nom: string, debut: string, fin: string}>
     */
    public static function propositionEtapes(string $debut, string $fin): array
    {
        $min = fn (string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
        $hh = fn (int $m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        [$d, $f] = [$min($debut), $min($fin)];
        $etapes = [];
        $cumul = 0.0;
        foreach (self::ETAPES as $i => $nom) {
            $a = $d + (int) (round(($f - $d) * $cumul / 5) * 5);
            $cumul += self::PARTS[$i];
            $b = $i === count(self::ETAPES) - 1 ? $f : $d + (int) (round(($f - $d) * $cumul / 5) * 5);
            $etapes[] = ['nom' => $nom, 'debut' => $hh($a), 'fin' => $hh($b)];
        }

        return $etapes;
    }

    /** La formule qui recouvre le plus l'horaire (null si aucune ne le touche). */
    public function formulePour(string $debut, string $fin): ?object
    {
        $min = fn (string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
        [$d, $f] = [$min($debut), $min($fin)];
        $meilleure = null;
        $recouvre = 0;
        foreach ($this->formules() as $fo) {
            $r = min($f, $min($fo->heure_fin)) - max($d, $min($fo->heure_debut));
            if ($r > $recouvre) {
                [$meilleure, $recouvre] = [$fo, $r];
            }
        }

        return $meilleure;
    }

    /**
     * Prix d'une salle à une date pour une formule, avec les options choisies.
     *
     * @param  list<string>  $options
     * @return array{saison: object, formule: object, prix: float, options: array<string, float>, sans_prix: list<string>, total: float, note: ?string}|null
     */
    public function prix(int $idSalle, string $date, int $idFormule, array $options = []): ?array
    {
        $saison = $this->saison($date);
        $formule = DB::table('tarif_formules')->find($idFormule);
        if (! $saison || ! $formule) {
            return null;
        }
        $ligne = DB::table('tarif_lignes as l')->join('tarif_ligne_salle as ls', 'ls.id_ligne', '=', 'l.id')
            ->where('l.id_saison', $saison->id)->where('l.id_formule', $idFormule)->where('ls.id_salle', $idSalle)
            ->orderByDesc('l.id')->first(['l.*']);
        if (! $ligne) {
            return null;
        }
        $supplements = self::options($ligne->options);
        $choisies = [];
        $sansPrix = [];
        foreach ($options as $o) {
            isset($supplements[$o]) ? $choisies[$o] = $supplements[$o] : $sansPrix[] = $o;
        }

        return ['saison' => $saison, 'formule' => $formule, 'prix' => (float) $ligne->prix, 'options' => $choisies, 'sans_prix' => $sansPrix,
            'total' => round((float) $ligne->prix + array_sum($choisies), 3), 'note' => $ligne->note];
    }

    /**
     * La grille d'une date : [id formule => [id salle => ligne (prix, options, note)]] et la saison.
     *
     * @return array{saison: ?object, prix: array<int, array<int, object>>}
     */
    public function grille(string $date): array
    {
        $saison = $this->saison($date);

        return ['saison' => $saison, 'prix' => $saison ? $this->prixSaison($saison->id) : []];
    }

    /** @return array<int, array<int, object>> [id formule => [id salle => ligne]] d'une saison */
    public function prixSaison(int $idSaison): array
    {
        $grille = [];
        $lignes = DB::table('tarif_lignes as l')->join('tarif_ligne_salle as ls', 'ls.id_ligne', '=', 'l.id')
            ->where('l.id_saison', $idSaison)->orderBy('l.id')->get(['l.*', 'ls.id_salle']);
        foreach ($lignes as $l) {
            $l->options = self::options($l->options);
            $grille[(int) $l->id_formule][(int) $l->id_salle] = $l;
        }

        return $grille;
    }

    /** @return array<string, float> */
    public static function options(mixed $json): array
    {
        $o = is_array($json) ? $json : (json_decode((string) $json, true) ?: []);

        return collect($o)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v)->all();
    }

    /** Case d'un jour coloré par sa saison. */
    public static function classesJour(?string $couleur): string
    {
        return self::COULEURS_JOUR[$couleur] ?? self::COULEURS_JOUR['violet'];
    }

    /** Badge d'une couleur de saison. */
    public static function classes(?string $couleur): string
    {
        return self::COULEURS[$couleur] ?? self::COULEURS['violet'];
    }
}
