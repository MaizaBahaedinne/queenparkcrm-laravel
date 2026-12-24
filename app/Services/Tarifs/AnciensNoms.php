<?php

namespace App\Services\Tarifs;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Support\DetailsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Noms écrits dans les réservations (anciennes surtout) qui ne figurent pas dans la liste des tarifs :
 * « Seif El Shem » alors que la liste dit « Saif Echem ». Les statistiques et les fiches ne les relient pas.
 * On propose l'élément le plus proche ; une fois confirmé, le nom est remplacé dans toutes les réservations.
 */
class AnciensNoms
{
    /**
     * Noms absents de la liste, du plus fréquent au plus rare.
     *
     * @return list<array{nom: string, nombre: int, suggestion: ?string}>
     */
    public function orphelins(string $type): array
    {
        $conf = CatalogueService::CATALOGUES[$type] ?? throw new RegleMetier('Liste inconnue.');
        $officiels = $this->officiels($type);
        $noms = [];
        foreach ($this->reservations($conf['service']) as $r) {
            foreach ($this->valeurs($r->options_choisies, $conf['cle']) as $nom) {
                $cle = self::cle($nom);
                if ($cle === '' || isset($officiels[$cle])) {
                    continue;
                }
                $noms[$cle] ??= ['nom' => self::propre($nom), 'nombre' => 0];
                $noms[$cle]['nombre']++;
            }
        }
        $liste = array_values(array_map(fn ($n) => $n + ['suggestion' => self::suggestion($n['nom'], array_values($officiels))], $noms));
        usort($liste, fn ($a, $b) => [$b['nombre'], $a['nom']] <=> [$a['nombre'], $b['nom']]);

        return $liste;
    }

    /** Nombre de noms à corriger, toutes listes confondues. */
    public function total(): int
    {
        return array_sum(array_map(fn ($t) => count($this->orphelins($t)), array_keys(CatalogueService::CATALOGUES)));
    }

    /**
     * Remplace $ancien par $nouveau (un nom de la liste) dans toutes les réservations de ce service.
     *
     * @return int réservations modifiées
     */
    public function rattacher(string $type, string $ancien, string $nouveau): int
    {
        $conf = CatalogueService::CATALOGUES[$type] ?? throw new RegleMetier('Liste inconnue.');
        $nouveau = $this->officiels($type)[self::cle($nouveau)] ?? throw new RegleMetier("« $nouveau » n'est pas dans la liste.");
        $cle = $conf['cle'];
        $vise = self::cle($ancien);
        if ($vise === '') {
            return 0;
        }

        return DB::transaction(function () use ($conf, $cle, $vise, $nouveau) {
            $n = 0;
            foreach ($this->reservations($conf['service'], true) as $r) {
                $o = json_decode((string) $r->options_choisies, true);
                if (! is_array($o) || ! isset($o[$cle])) {
                    continue;
                }
                $avant = $o[$cle];
                if (is_array($avant)) {
                    $apres = [];
                    foreach ($avant as $v) {
                        $v = is_scalar($v) && self::cle((string) $v) === $vise ? $nouveau : $v;
                        // pas deux fois le même chanteur
                        if (! is_scalar($v) || ! in_array(self::cle((string) $v), array_map(fn ($x) => is_scalar($x) ? self::cle((string) $x) : '', $apres), true)) {
                            $apres[] = $v;
                        }
                    }
                } else {
                    $apres = is_scalar($avant) && self::cle((string) $avant) === $vise ? $nouveau : $avant;
                }
                if ($apres !== $avant) {
                    $o[$cle] = $apres;
                    Reservation::whereKey($r->id)->update(['options_choisies' => json_encode($o, JSON_UNESCAPED_UNICODE)]);
                    $n++;
                }
            }

            return $n;
        });
    }

    /** Nom comparé : minuscules, espaces simples (comme la fiche et les statistiques). */
    public static function cle(string $nom): string
    {
        return mb_strtolower(self::propre($nom));
    }

    public static function propre(string $nom): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($nom, ENT_QUOTES, 'UTF-8')));
    }

    /**
     * L'élément de la liste qui ressemble le plus au nom (orthographe approchée : sans accents, lettres
     * doublées, ou/i/y/ai/ei confondus…), ou null si rien n'est assez proche.
     *
     * @param  list<string>  $liste
     */
    public static function suggestion(string $nom, array $liste): ?string
    {
        $a = self::son($nom);
        if ($a === '') {
            return null;
        }
        $meilleur = null;
        $score = 0.0;
        foreach ($liste as $candidat) {
            $b = self::son($candidat);
            if ($b === '') {
                continue;
            }
            similar_text($a, $b, $pourcent);
            $s = $pourcent / 100;
            // tous les mots de l'un se retrouvent dans l'autre (« Houssine el efrit » / « Houcine Ameur El Efrit »)
            $motsA = self::mots($nom);
            $motsB = self::mots($candidat);
            $communs = count(array_filter($motsA, fn ($m) => in_array($m, $motsB, true)));
            $s = max($s, $communs && $communs === min(count($motsA), count($motsB)) ? 0.75 + 0.05 * $communs : 0);
            if ($s > $score) {
                [$score, $meilleur] = [$s, $candidat];
            }
        }

        return $score >= 0.7 ? $meilleur : null;
    }

    /** Lettres seules, orthographe simplifiée. */
    private static function son(string $t): string
    {
        $t = strtolower(Str::ascii($t));
        $t = (string) preg_replace('/[^a-z]+/', '', $t);
        $t = strtr($t, ['ou' => 'u', 'ai' => 'e', 'ei' => 'e', 'ey' => 'e', 'y' => 'i', 'ch' => 'c', 'sh' => 'c', 'k' => 'q', 'z' => 's', 'ph' => 'f']);

        return (string) preg_replace('/(.)\1+/', '$1', $t);
    }

    /** @return list<string> mots significatifs (au moins 3 lettres), orthographe simplifiée */
    private static function mots(string $t): array
    {
        $mots = preg_split('/[^a-z]+/', strtolower(Str::ascii($t))) ?: [];

        return array_values(array_unique(array_map(fn ($m) => self::son($m), array_filter($mots, fn ($m) => strlen($m) >= 3))));
    }

    /** @return array<string, string> nom comparé → nom de la liste */
    private function officiels(string $type): array
    {
        DetailsService::oublierOfficiels();

        return DetailsService::officiels(match ($type) {
            'artiste' => 'artistes',
            'chanteur' => 'chanteurs',
            default => 'packs',
        });
    }

    /** @return iterable<object{id: int, options_choisies: ?string}> */
    private function reservations(string $service, bool $verrou = false): iterable
    {
        return DB::table('reservations')->where('type_service', $service)->whereNotNull('options_choisies')
            ->when($verrou, fn ($q) => $q->lockForUpdate())->orderBy('id')->get(['id', 'options_choisies']);
    }

    /** @return list<string> */
    private function valeurs(?string $json, string $cle): array
    {
        $o = json_decode((string) $json, true);
        $v = is_array($o) ? ($o[$cle] ?? null) : null;

        return array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? (string) $x : '', is_array($v) ? $v : [$v]), fn ($x) => trim($x) !== ''));
    }
}
