<?php

use App\Support\NomPropre;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Noms déjà enregistrés : première lettre de chaque mot en majuscule (mariés, clients, artistes, chanteurs,
 * personnel, partenaires…). Les nouveaux le sont à chaque enregistrement (Model::boot, NomPropre).
 */
return new class extends Migration
{
    /** table → colonnes */
    private const COLONNES = [
        'reservations' => ['nom_client', 'prenom_client', 'noms_maries'],
        'clients' => ['nom', 'prenom'],
        'prospects' => ['nom', 'prenom'],
        'invitations' => ['prenom_1', 'prenom_2'],
        'reservation_satisfaction' => ['nom_prenom_client', 'nom_receptionnaire'],
        'artistes' => ['nom_artiste'],
        'chanteurs' => ['nom_chanteur'],
        'serveurs' => ['nom', 'urgence_nom'],
        'utilisateurs' => ['nom'],
        'contacts_prestataires' => ['nom'],
        'partenaires_apporteurs' => ['nom', 'contact'],
        'demandes_limousine' => ['passager_nom'],
    ];

    public function up(): void
    {
        foreach (self::COLONNES as $table => $colonnes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $colonnes = array_values(array_filter($colonnes, fn ($c) => Schema::hasColumn($table, $c)));
            if ($colonnes === []) {
                continue;
            }
            DB::table($table)->select(['id', ...$colonnes])->orderBy('id')->chunkById(500, function ($lignes) use ($table, $colonnes) {
                foreach ($lignes as $l) {
                    $changes = [];
                    foreach ($colonnes as $c) {
                        $avant = $l->{$c};
                        if (is_string($avant) && $avant !== '') {
                            $apres = NomPropre::majuscules($avant);
                            if ($apres !== $avant) {
                                $changes[$c] = $apres;
                            }
                        }
                    }
                    if ($changes) {
                        DB::table($table)->where('id', $l->id)->update($changes);
                    }
                }
            });
        }

        // salaires (clé : cycle + employé, sans id) : nom par nom, sans toucher à la date de mise à jour
        if (Schema::hasTable('salaires_mois')) {
            foreach (DB::table('salaires_mois')->distinct()->pluck('nom') as $nom) {
                $propre = NomPropre::majuscules((string) $nom);
                if ($propre !== $nom) {
                    DB::table('salaires_mois')->whereRaw('BINARY nom = ?', [$nom])->update(['nom' => $propre, 'maj' => DB::raw('maj')]);
                }
            }
        }
    }

    public function down(): void
    {
        // pas de retour : l'ancienne écriture n'est pas gardée
    }
};
