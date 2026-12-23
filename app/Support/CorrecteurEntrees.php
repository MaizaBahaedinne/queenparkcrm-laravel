<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * ✍️ Aide d'écriture pour les entrées du couple (ce qu'il apporte) : corrige l'orthographe des noms courants
 * (« gato » → « Gâteau », « 3asir » ou « عصير » → « Jus », « bouteil d o » → « Bouteilles d'eau »…).
 *
 * Tout se fait ici, sans service extérieur : un dictionnaire des entrées habituelles (français, tunisien écrit en
 * lettres latines, arabe) et une comparaison tolérante (accents, lettres doublées, pluriels, petites fautes de frappe).
 *  - sûr : un seul nom proche → on corrige tout de suite ;
 *  - pas sûr : on propose (« Vouliez-vous dire… ») ;
 *  - inconnu : on garde le texte, juste nettoyé (espaces, majuscule).
 */
final class CorrecteurEntrees
{
    /** Nom correct => façons de l'écrire (fautes, tunisien, arabe). */
    public const DICTIONNAIRE = [
        'Gâteau' => ['gateau', 'gato', 'gatou', 'gatau', 'gatto', 'gateu', 'قاطو', 'كعكة', 'gâteau de mariage'],
        'Pièce montée' => ['piece montee', 'pies montee', 'piesse montee', 'piece monte'],
        'Gâteaux secs' => ['gateaux secs', 'gato sec', 'gateau sec', 'petits fours', 'petit four'],
        'Jus' => ['jus', 'ju', 'juice', 'jous', 'jus de fruit', 'jus de fruits', '3asir', 'asir', '3assir', 'عصير', 'عصائر'],
        'Bouteilles d\'eau' => ['bouteilles d eau', 'bouteille d eau', 'bouteille eau', 'bouteil d o', 'eau', 'eau minerale', 'ma', 'mé', 'mee', 'ماء', 'مياه', 'قارورة ماء'],
        'Boissons gazeuses' => ['boissons gazeuses', 'boisson gazeuse', 'gazouz', 'gazous', 'qazouz', 'gazoz', 'قازوز', 'مشروبات غازية', 'limonade'],
        'Boissons' => ['boissons', 'boisson', 'bwason', 'مشروبات'],
        'Coca-Cola' => ['coca', 'coca cola', 'cocacola', 'koka', 'كوكا'],
        'Fanta' => ['fanta', 'فانتا'],
        'Boga' => ['boga', 'bouga', 'بوقا'],
        'Plateaux de fruits' => ['plateaux de fruits', 'plateau de fruits', 'plateau fruit', 'plato fruit', 'fruits', 'fruit', 'ghalla', 'ghala', 'fakia', 'غلال', 'فاكهة', 'فواكه'],
        'Chocolat' => ['chocolat', 'chocola', 'chokolat', 'chakleta', 'chocolats', 'شكلاطة', 'شوكولاتة'],
        'Bonbons' => ['bonbons', 'bonbon', 'bombon', 'حلوى'],
        'Dragées' => ['dragees', 'dragee', 'drage', 'draje'],
        'Baklawa' => ['baklawa', 'baklewa', 'baklava', 'بقلاوة'],
        'Mlabes' => ['mlabes', 'mlabbes', 'mlebes', 'ملبس'],
        'Kaak warka' => ['kaak warka', 'kaak', 'ka3k', 'كعك ورقة', 'كعك'],
        'Bjaouia' => ['bjaouia', 'bjawia', 'بجاوية'],
        'Ghraiba' => ['ghraiba', 'ghriba', 'غريبة'],
        'Pâtisseries' => ['patisseries', 'patisserie', 'patiseri', 'حلويات'],
        'Glace' => ['glace', 'glas', 'gelato', 'مثلجات', 'قلاص'],
        'Café' => ['cafe', 'kahwa', 'qahwa', 'قهوة'],
        'Thé' => ['the', 'tay', 'تاي', 'شاي'],
        'Bougies' => ['bougies', 'bougie', 'bouji', 'شموع'],
        'Fleurs' => ['fleurs', 'fleur', 'flor', 'ورد'],
        'Serviettes' => ['serviettes', 'serviette', 'servyet', 'محارم'],
        'Verres' => ['verres', 'verre', 'كؤوس'],
        'Assiettes' => ['assiettes', 'assiette', 'asiet', 'صحون'],
    ];

    /** Mots seuls, pour corriger mot par mot un nom qui n'est pas dans le dictionnaire (« plato de gato » → « plateau de gâteau »). */
    private const MOTS = ['gâteau', 'gâteaux', 'jus', 'eau', 'bouteille', 'bouteilles', 'plateau', 'plateaux', 'fruits', 'chocolat', 'boisson', 'boissons',
        'gazeuse', 'gazeuses', 'bonbons', 'dragées', 'pâtisseries', 'pièce', 'montée', 'café', 'thé', 'glace', 'bougies', 'fleurs', 'serviettes', 'verres',
        'assiettes', 'cartons', 'carton', 'boîtes', 'boîte', 'paquets', 'paquet', 'secs', 'orange', 'pomme', 'fraise', 'mangue', 'citron', 'amandes', 'noisettes'];

    /**
     * @return array{texte: string, corrige: bool, suggestions: list<string>}
     */
    public static function corriger(string $saisie): array
    {
        $propre = self::nettoyer($saisie);
        if ($propre === '') {
            return ['texte' => '', 'corrige' => false, 'suggestions' => []];
        }
        $cle = self::cle($propre);

        // 1. le nom entier
        $classement = [];
        foreach (self::DICTIONNAIRE as $nom => $variantes) {
            $meilleure = PHP_INT_MAX;
            foreach ([$nom, ...$variantes] as $v) {
                $meilleure = min($meilleure, self::distance($cle, self::cle($v)));
            }
            $classement[$nom] = $meilleure;
        }
        asort($classement);
        $seuil = self::seuil($cle);
        $proches = array_keys(array_filter($classement, fn ($d) => $d <= $seuil));
        $premier = array_key_first($classement);
        if ($classement[$premier] === 0 || (count($proches) === 1 && $classement[$premier] <= $seuil)) {
            return ['texte' => $premier, 'corrige' => $premier !== $propre, 'suggestions' => []];
        }
        if ($proches) {
            return ['texte' => $propre, 'corrige' => false, 'suggestions' => array_slice($proches, 0, 3)];
        }

        // 2. mot par mot : on propose, sans corriger d'office
        $mots = preg_split('/\s+/u', $propre);
        $change = false;
        foreach ($mots as $i => $mot) {
            $k = self::cle($mot);
            if (mb_strlen($k) < 3 || preg_match("/[\d']/", $mot)) {
                continue;
            }
            $trouve = collect(self::MOTS)->map(fn ($m) => [$m, self::distance($k, self::cle($m))])->sortBy(1)->first();
            if ($trouve[1] <= self::seuil($k) && Str::ascii(mb_strtolower($mot)) !== Str::ascii($trouve[0])) {
                $mots[$i] = $trouve[0];
                $change = true;
            }
        }
        $proposition = Str::ucfirst(implode(' ', $mots));

        return ['texte' => $propre, 'corrige' => false, 'suggestions' => $change && $proposition !== $propre ? [$proposition] : []];
    }

    /** Liste pour la saisie (proposée pendant la frappe). */
    public static function noms(): array
    {
        return array_keys(self::DICTIONNAIRE);
    }

    /** Espaces en trop retirés, première lettre en majuscule. */
    public static function nettoyer(string $saisie): string
    {
        $t = Str::squish(str_replace(['’', '`'], "'", $saisie));
        // « d eau », « d orange » → « d'eau », « d'orange »
        $t = preg_replace("/\\b([dDlL])\\s*'?\\s+(?=[aeiouhyéèêàâîôûAEIOUHY])/u", "$1'", $t);

        return Str::ucfirst($t);
    }

    /** Forme de comparaison : sans accents ni majuscules, lettres doublées réduites, pluriels et sons proches ramenés. */
    private static function cle(string $t): string
    {
        $t = mb_strtolower(trim($t));
        if (preg_match('/\p{Arabic}/u', $t)) {
            return preg_replace('/\s+/u', ' ', $t);
        }
        $t = Str::ascii($t);
        $t = preg_replace('/[^a-z0-9]+/', ' ', $t);
        $t = str_replace(['eau', 'au', 'ph', 'qu', 'ck'], ['o', 'o', 'f', 'k', 'k'], $t);
        $t = preg_replace('/(.)\1+/', '$1', $t);
        $t = preg_replace('/(?<=[a-z]{3})[sx]\b/', '', $t);   // pluriels
        $t = preg_replace('/(?<=[a-z]{3})e\b/', '', $t);      // e muet final

        return trim(preg_replace('/\s+/', ' ', $t));
    }

    private static function seuil(string $cle): int
    {
        $n = mb_strlen($cle);

        return match (true) {
            $n <= 3 => 0,
            $n <= 6 => 1,
            $n <= 11 => 2,
            default => 3,
        };
    }

    private static function distance(string $a, string $b): int
    {
        if ($a === $b) {
            return 0;
        }
        if (preg_match('/[^\x00-\x7F]/', $a.$b)) {
            // arabe : comparaison exacte seulement
            return PHP_INT_MAX / 2;
        }

        return levenshtein($a, $b);
    }
}
