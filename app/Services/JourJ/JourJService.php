<?php

namespace App\Services\JourJ;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Models\Satisfaction;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Services\Salles\DistributionEntrees;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Le jour de l'événement d'un contrat de salle (ancien voir_contrat.php, fenêtres Équipe, Entrées, Évaluation) :
 *  - l'équipe des serveurs affectés (reservation_serveurs) ;
 *  - les entrées : ce que le couple apporte (quantité, nature, moment), puis consommé / retourné en fin de soirée ;
 *  - l'évaluation & décharge (reservation_satisfaction) : notes, réceptionnaire, photo, remarque.
 * Le couple retrouve tout cela dans son espace client, page « Votre soirée ».
 */
class JourJService
{
    /** Lien du réceptionnaire (celui qui récupère le reste) avec les mariés. */
    public const RELATIONS = [
        'pere' => 'Père', 'mere' => 'Mère', 'frere' => 'Frère', 'soeur' => 'Sœur', 'grand_pere' => 'Grand-père', 'grand_mere' => 'Grand-mère',
        'cousin' => 'Cousin(e)', 'oncle' => 'Oncle', 'tante' => 'Tante', 'ami' => 'Ami(e)',
    ];

    public const LONGUEUR_REMARQUE = 2000;

    public function __construct(private Historique $historique) {}

    /** Serveurs affectés au contrat, par nom. Le chef d'équipe en fait toujours partie (contrats de salle). */
    public function equipe(Reservation $r): Collection
    {
        $affectes = DB::table('reservation_serveurs as rs')->join('serveurs as s', 's.id', '=', 'rs.id_serveur')
            ->where('rs.id_reservation', $r->id)->get(['s.id', 's.nom', 's.photo', 's.poste', 's.type_employe']);

        return self::avecChefs($affectes, $r->type_service === 'salle');
    }

    /**
     * Chefs d'équipe (accès « permanent », hors personnel mensuel) de l'équipe de service :
     * ils sont affectés d'office à toutes les soirées de salle.
     */
    public static function chefs(): Collection
    {
        return self::personnelDeService()->filter(fn ($s) => $s->type_acces === 'permanent' && $s->type_employe !== 'personnel')->values();
    }

    /** Ajoute les chefs d'équipe à une équipe (sans doublon), marque chacun (est_chef) et trie par nom. */
    public static function avecChefs(Collection $equipe, bool $salle = true, ?Collection $chefs = null): Collection
    {
        $chefs = $salle ? ($chefs ?? self::chefs()) : collect();
        $ids = $chefs->pluck('id')->map(fn ($v) => (int) $v)->all();

        return $equipe->concat($chefs)->unique(fn ($s) => (int) $s->id)
            ->map(fn ($s) => (object) ((array) $s + ['est_chef' => in_array((int) $s->id, $ids, true)]))
            ->sortBy(fn ($s) => mb_strtolower((string) $s->nom))->values();
    }

    /**
     * Personnel qu'on peut mettre dans l'équipe d'une soirée : serveurs, femmes de ménage, sécurité, maintenance,
     * animation soirée (config « equipe_service »). Une ancienne fiche sans poste compte comme serveur.
     */
    public static function personnelDeService(): Collection
    {
        $postes = config('queenpark.equipe_service');

        return DB::table('serveurs')
            ->where(fn ($q) => $q->whereIn('poste', $postes)->orWhere(fn ($q) => $q->where(fn ($q) => $q->whereNull('poste')->orWhere('poste', ''))->where('type_employe', 'serveur')))
            ->orderBy('nom')->get(['id', 'nom', 'photo', 'poste', 'type_employe', 'type_acces']);
    }

    /** Serveur (poste « serveur », ou ancien compte sans poste de type serveur) : pas femme de ménage, sécurité… */
    public static function estServeur(object $p): bool
    {
        return (string) $p->poste === 'serveur' || ((string) $p->poste === '' && ($p->type_employe ?? null) === 'serveur');
    }

    /** Les serveurs seulement : ce que le chef d'équipe choisit pour une soirée. */
    public static function serveurs(): Collection
    {
        return self::personnelDeService()->filter(fn ($p) => self::estServeur($p))->values();
    }

    /**
     * Personnel regroupé par catégorie (poste) : d'abord l'équipe de service dans l'ordre de « equipe_service »,
     * puis les autres postes dans l'ordre de « types_comptes », puis « Autres » (poste vide ou inconnu). Clé : libellé de la catégorie.
     *
     * @return Collection<string, Collection<int, object>>
     */
    public static function parCategorie(Collection $personnes): Collection
    {
        $types = config('queenpark.types_comptes');
        $ordre = array_flip(array_values(array_unique(array_merge(config('queenpark.equipe_service'), array_keys($types)))));

        return $personnes
            ->groupBy(fn ($p) => array_key_exists((string) $p->poste, $types) ? $p->poste : (($p->type_employe ?? null) === 'serveur' && (string) $p->poste === '' ? 'serveur' : ''))
            ->sortBy(fn ($groupe, $poste) => $ordre[$poste] ?? PHP_INT_MAX)
            ->mapWithKeys(fn ($groupe, $poste) => [
                $poste === '' ? 'Autres' : ($poste === 'serveur' ? 'Serveurs' : $types[$poste]['label']) => $groupe->values(),
            ]);
    }

    /** @param list<int> $ids */
    public function affecter(Reservation $r, array $ids, Utilisateur $par): bool
    {
        $chefs = $r->type_service === 'salle' ? self::chefs()->pluck('id')->map(fn ($v) => (int) $v)->all() : [];
        $ids = array_merge(array_map('intval', $ids), $chefs); // le chef d'équipe est toujours dans l'équipe
        $ids = self::personnelDeService()->whereIn('id', $ids)->sortBy('id')->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        $avant = DB::table('reservation_serveurs')->where('id_reservation', $r->id)->orderBy('id_serveur')->pluck('id_serveur')->map(fn ($v) => (int) $v)->all();
        if ($avant === $ids) {
            return false;
        }
        DB::transaction(function () use ($r, $ids, $par, $avant, $chefs) {
            DB::table('reservation_serveurs')->where('id_reservation', $r->id)->delete();
            DB::table('reservation_serveurs')->insert(array_map(fn ($id) => ['id_reservation' => $r->id, 'id_serveur' => $id], $ids));
            $noms = DB::table('serveurs')->whereIn('id', $ids)->orderBy('nom')->pluck('nom')->all();
            $this->historique->noter($r, $par, "Mise à jour de l'équipe des serveurs affectés.", [], $noms ? [implode(', ', $noms)] : ['Aucun serveur']);
            // 🔔 seulement les nouveaux affectés qui ont un compte (pas le chef, présent à chaque soirée)
            $comptes = DB::table('serveurs')->whereIn('id', array_diff($ids, $avant, $chefs))->whereNotNull('id_utilisateur')->pluck('id_utilisateur')->map(fn ($v) => (int) $v)->all();
            if ($comptes) {
                app(Activite::class)->personnel('affectation', $comptes, 'Vous êtes affecté(e) · '.Activite::decrire($r),
                    $r->heure_debut ? 'Début : '.Format::heure($r->heure_debut) : null, route('serveur.soiree', $r, false), $r->id, $par);
            }
        });

        return true;
    }

    public function entrees(Reservation $r): Collection
    {
        return DB::table('reservation_entrees')->where('id_reservation', $r->id)->orderBy('id')->get();
    }

    /**
     * Enregistre la liste des entrées. Les lignes existantes gardent qui les a ajoutées et quand ;
     * une ligne sans quantité ni nature est retirée.
     *
     * @param  list<array{id?: int|string|null, quantite?: ?string, nature?: ?string, moment?: ?string}>  $lignes
     */
    public function enregistrerEntrees(Reservation $r, array $lignes, Utilisateur $par): void
    {
        DB::transaction(function () use ($r, $lignes, $par) {
            $gardees = [];
            foreach ($lignes as $l) {
                $qte = mb_substr(trim((string) ($l['quantite'] ?? '')), 0, 50);
                $nature = mb_substr(trim((string) ($l['nature'] ?? '')), 0, 255);
                $moment = mb_substr(trim((string) ($l['moment'] ?? '')), 0, 50);
                if ($qte === '' || $nature === '') {
                    continue;
                }
                $existante = DB::table('reservation_entrees')->where('id', (int) ($l['id'] ?? 0))->where('id_reservation', $r->id);
                if ($avant = $existante->first()) {
                    $existante->update(['quantite' => $qte, 'nature' => $nature, 'moment' => $moment]);
                    if ((string) $avant->moment !== $moment) {
                        // nouveau moment = nouvelle phase : l'entrée quitte sa place dans la distribution et va à la fin de sa phase
                        $ailleurs = DB::table('reservation_distributions')->where('id_entree', $avant->id)->get()
                            ->filter(fn ($d) => DistributionEntrees::phaseDe($moment, [['nom' => (string) $d->phase]]) === null)->pluck('id');
                        DB::table('reservation_distributions')->whereIn('id', $ailleurs->all() ?: [0])->delete();
                    }
                    $gardees[] = (int) $l['id'];

                    continue;
                }
                $gardees[] = DB::table('reservation_entrees')->insertGetId(['id_reservation' => $r->id, 'quantite' => $qte, 'nature' => $nature, 'moment' => $moment,
                    'ajoute_par' => mb_substr($par->nom ?: $par->email, 0, 100), 'date_ajout' => now()]);
            }
            DB::table('reservation_entrees')->where('id_reservation', $r->id)->whereNotIn('id', $gardees ?: [0])->delete();
            // une entrée retirée sort aussi de la distribution
            DB::table('reservation_distributions')->where('id_reservation', $r->id)->whereNotIn('id_entree', $gardees ?: [0])->delete();
            $this->historique->noter($r, $par, 'Modification de la liste des entrées.');
        });
    }

    /**
     * Compte serveur : ajoute des entrées sans toucher à celles déjà enregistrées (ni modification ni suppression).
     * Une ligne sans quantité ni nature est ignorée. Renvoie le nombre d'entrées ajoutées.
     *
     * @param  list<array{quantite?: ?string, nature?: ?string, moment?: ?string}>  $lignes
     */
    public function ajouterEntrees(Reservation $r, array $lignes, Utilisateur $par): int
    {
        return DB::transaction(function () use ($r, $lignes, $par) {
            $n = 0;
            foreach ($lignes as $l) {
                $qte = mb_substr(trim((string) ($l['quantite'] ?? '')), 0, 50);
                $nature = mb_substr(trim((string) ($l['nature'] ?? '')), 0, 255);
                if ($qte === '' || $nature === '') {
                    continue;
                }
                DB::table('reservation_entrees')->insert(['id_reservation' => $r->id, 'quantite' => $qte, 'nature' => $nature,
                    'moment' => mb_substr(trim((string) ($l['moment'] ?? '')), 0, 50),
                    'ajoute_par' => mb_substr($par->nom ?: $par->email, 0, 100), 'date_ajout' => now()]);
                $n++;
            }
            if ($n > 0) {
                $this->historique->noter($r, $par, $n === 1 ? 'Ajout d\'une entrée.' : "Ajout de {$n} entrées.");
            }

            return $n;
        });
    }

    /** Le compte de fin de soirée est fait dès qu'une entrée a son reste (les serveurs ne modifient plus les entrées). */
    public static function clotureFaite(Collection $entrees): bool
    {
        return $entrees->contains(fn ($e) => $e->quantite_restante !== null && $e->quantite_restante !== '');
    }

    /** Nombre au début d'une quantité (« 40 bouteilles » → 40), ou null. */
    public static function nombre(?string $quantite): ?float
    {
        return preg_match('/\d+(?:[.,]\d+)?/', (string) $quantite, $m) ? (float) str_replace(',', '.', $m[0]) : null;
    }

    /**
     * Sorties de fin de soirée (ancien voir_reservation.php) : le serveur donne ce qui reste de chaque entrée,
     * le consommé est calculé (entrée − reste, jamais négatif). Toutes les entrées doivent avoir leur reste.
     *
     * @param  array<int|string, ?string>  $restes  par id d'entrée
     */
    public function enregistrerSorties(Reservation $r, array $restes, Utilisateur $par): void
    {
        $entrees = $this->entrees($r);
        if ($entrees->isEmpty()) {
            throw new RegleMetier("Ajoutez d'abord les entrées.");
        }
        $valeurs = [];
        foreach ($entrees as $e) {
            $reste = str_replace(',', '.', trim((string) ($restes[$e->id] ?? '')));
            if ($reste === '' || ! is_numeric($reste) || (float) $reste < 0) {
                throw new RegleMetier('Donnez le reste de chaque entrée (0 si tout est consommé).', "restes.{$e->id}");
            }
            $entree = self::nombre($e->quantite);
            $reste = (float) $reste;
            if ($entree !== null && $reste > $entree) {
                throw new RegleMetier("Le reste ne peut pas dépasser la quantité entrée ({$e->quantite}).", "restes.{$e->id}");
            }
            $valeurs[$e->id] = ['quantite_restante' => self::texteNombre($reste), 'quantite_consommee' => $entree === null ? '' : self::texteNombre(max(0, $entree - $reste))];
        }
        DB::transaction(function () use ($r, $valeurs, $par) {
            foreach ($valeurs as $id => $v) {
                DB::table('reservation_entrees')->where('id', $id)->where('id_reservation', $r->id)->update($v);
            }
            $this->historique->noter($r, $par, 'Sorties de fin de soirée enregistrées (reste et consommé de chaque entrée).');
        });
    }

    private static function texteNombre(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    public function evaluation(Reservation $r): ?Satisfaction
    {
        return Satisfaction::where('id_reservation', $r->id)->latest('id')->first();
    }

    /**
     * Évaluation & décharge de fin de soirée (une par contrat ; la refaire la remplace).
     *
     * @param  array{note_salle: int, note_service: int, nom_receptionnaire: string, relation_receptionnaire: string, remarque?: ?string}  $donnees
     * @param  array<int|string, array{consommee?: ?string, retournee?: ?string}>  $bilan  par id d'entrée
     */
    public function evaluer(Reservation $r, array $donnees, array $bilan, ?UploadedFile $photo, Utilisateur $par): Satisfaction
    {
        foreach (['note_salle', 'note_service'] as $n) {
            if ((int) $donnees[$n] < 1 || (int) $donnees[$n] > 5) {
                throw new RegleMetier('Choisissez une note de 1 à 5.', $n);
            }
        }
        $nom = trim($donnees['nom_receptionnaire']);
        if ($nom === '') {
            throw new RegleMetier('Le nom du réceptionnaire est obligatoire.', 'nom_receptionnaire');
        }
        if (! isset(self::RELATIONS[$donnees['relation_receptionnaire'] ?? ''])) {
            throw new RegleMetier('Choisissez la relation du réceptionnaire avec les mariés.', 'relation_receptionnaire');
        }

        $chemin = null;
        if ($photo) {
            $ext = match ($photo->getMimeType()) {
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', default => null,
            };
            if (! $ext || ! @getimagesize($photo->getRealPath())) {
                throw new RegleMetier('La photo doit être une vraie image (JPG, PNG, WEBP).', 'photo');
            }
            $fichier = Str::random(32).'.'.$ext;
            Storage::disk('satisfaction')->putFileAs('', $photo, $fichier);
            $chemin = 'uploads/satisfaction/'.$fichier;
        }

        return DB::transaction(function () use ($r, $donnees, $bilan, $nom, $chemin, $par) {
            $ancienne = $this->evaluation($r);
            $e = Satisfaction::updateOrCreate(['id_reservation' => $r->id], [
                'nom_prenom_client' => $r->noms_maries ?: ($r->nom_client ?: 'Inconnu'),
                'nom_receptionnaire' => mb_substr($nom, 0, 255),
                'relation_receptionnaire' => $donnees['relation_receptionnaire'],
                'note_salle' => (int) $donnees['note_salle'], 'note_service' => (int) $donnees['note_service'],
                'remarque' => mb_substr(trim((string) ($donnees['remarque'] ?? '')), 0, self::LONGUEUR_REMARQUE),
                'photo_client' => $chemin ?? $ancienne?->photo_client,
                'ajoute_par' => mb_substr($par->nom ?: $par->email, 0, 100), 'date_ajout' => now(),
            ]);
            foreach ($bilan as $id => $b) {
                DB::table('reservation_entrees')->where('id', (int) $id)->where('id_reservation', $r->id)->update([
                    'quantite_consommee' => mb_substr(trim((string) ($b['consommee'] ?? '')), 0, 50),
                    'quantite_restante' => mb_substr(trim((string) ($b['retournee'] ?? '')), 0, 50),
                ]);
            }
            $this->historique->noter($r, $par, 'Évaluation & décharge de fin de soirée '.($ancienne ? 'modifiée' : 'remplie').'.', [],
                ["Salle : {$e->note_salle}/5 · Service : {$e->note_service}/5", "Réceptionnaire : {$e->nom_receptionnaire} (".self::RELATIONS[$e->relation_receptionnaire].')']);

            return $e;
        });
    }
}
