<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\DB;

/**
 * Numéros des prestataires : artistes, chanteurs, packs photo (catalogues Tarifs) et contacts troupe / limousine.
 * Dans les réservations, les prestataires sont rangés par leur nom : on les retrouve en comparant les noms.
 */
class Contacts
{
    public const TYPES = ['artiste' => 'Artiste', 'chanteur' => 'Chanteur', 'pack' => 'Photographe', 'troupe' => 'Troupe', 'limousine' => 'Chauffeur'];

    public static function cleNom(mixed $nom): string
    {
        return mb_strtolower(trim(html_entity_decode((string) $nom, ENT_QUOTES, 'UTF-8')));
    }

    /** @return array<string, array<string, object{id: int, nom: string, telephone: ?string}>> type => [nom normalisé => contact] */
    public static function index(): array
    {
        $idx = ['artiste' => [], 'chanteur' => [], 'pack' => [], 'troupe' => [], 'limousine' => []];
        foreach ([['artiste', 'artistes', 'nom_artiste'], ['chanteur', 'chanteurs', 'nom_chanteur'], ['pack', 'photographes', 'nom_pack']] as [$type, $table, $col]) {
            foreach (DB::table($table)->select('id', "$col as nom", 'telephone')->get() as $c) {
                $idx[$type][self::cleNom($c->nom)] = $c;
            }
        }
        foreach (DB::table('contacts_prestataires')->get(['id', 'type', 'nom', 'telephone']) as $c) {
            if (isset($idx[$c->type])) {
                $idx[$c->type][self::cleNom($c->nom)] = $c;
            }
        }

        return $idx;
    }
}
