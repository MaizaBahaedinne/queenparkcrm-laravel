<?php

namespace App\Services\Salles;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Distribution des entrées du couple pendant la soirée.
 *
 * Plan : pour chaque phase de la soirée (étapes de la formule : dîner, début, milieu, fin de soirée…), une liste
 * d'étapes dans l'ordre ; chaque étape contient une ou plusieurs entrées servies en même temps (en parallèle).
 * Une entrée peut être servie en plusieurs fois (quantité par distribution, vide = toute l'entrée).
 *
 * Le « moment » d'une entrée EST sa phase : une entrée notée « Dîner » est servie pendant le dîner, sans rien refaire.
 * La distribution ne sert qu'à régler l'ordre et les entrées servies en même temps ; elle met le moment à jour.
 *
 * Forme du plan : [indice de phase => [étape => [['entree' => id, 'quantite' => '…'], …]]].
 */
final class DistributionEntrees
{
    public const MAX_PAR_PHASE = 15;

    public function __construct(private PlanningSoiree $planning, private Historique $historique) {}

    /** @return list<array{nom: string, debut: ?int, fin: ?int}> */
    public function phases(Reservation $c): array
    {
        return $this->planning->phases($c);
    }

    public function entrees(Reservation $c): Collection
    {
        return DB::table('reservation_entrees')->where('id_reservation', $c->id)->orderBy('id')->get()->keyBy('id');
    }

    /** Traduction arabe des phases par défaut (aide pour l'équipe de salle). */
    public const ARABE = ['Dîner' => 'عشاء', 'Début de soirée' => 'في البداية', 'Milieu de soirée' => 'في المنتصف', 'Fin de soirée' => 'في النهاية'];

    private static function cle(string $t): string
    {
        return Str::of(preg_replace('/\(.*?\)/u', '', $t))->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString();
    }

    /**
     * Phase (indice) d'un moment noté sur une entrée : même nom, ou début de nom (« Début » = « Début de soirée »,
     * anciens moments « Dîner (عشاء) »…). Null si aucune phase ne correspond.
     *
     * @param  list<array{nom: string}>  $phases
     */
    public static function phaseDe(string $moment, array $phases): ?int
    {
        $m = self::cle($moment);
        if ($m === '') {
            return null;
        }
        foreach ([fn ($p) => $p === $m, fn ($p) => str_starts_with($p, $m.' ') || str_starts_with($m, $p.' ')] as $regle) {
            foreach ($phases as $i => $phase) {
                if ($regle(self::cle($phase['nom']))) {
                    return $i;
                }
            }
        }

        return null;
    }

    /** Le moment ramené au nom exact de sa phase (pour les listes « Moment ») ; inchangé s'il ne correspond à rien. */
    public static function nomPhase(string $moment, array $phases): string
    {
        $i = self::phaseDe($moment, $phases);

        return $i === null ? trim($moment) : $phases[$i]['nom'];
    }

    /**
     * Plan : les étapes enregistrées, puis chaque entrée qui n'y est pas encore, à la fin de la phase de son moment.
     *
     * @param  list<array{nom: string}>  $phases
     * @return array<int, list<list<array{entree: string, quantite: string}>>>
     */
    public static function planDe(array $phases, Collection $entrees, Collection $lignes): array
    {
        $lignes = $lignes->filter(fn ($d) => $entrees->has($d->id_entree));
        $plan = [];
        foreach ($phases as $p => $phase) {
            $plan[$p] = $lignes->where('phase', $phase['nom'])->groupBy('ordre')->sortKeys()->values()
                ->map(fn ($ensemble) => $ensemble->map(fn ($d) => ['entree' => (string) $d->id_entree, 'quantite' => (string) $d->quantite])->values()->all())
                ->all();
        }
        $placees = $lignes->filter(fn ($d) => collect($phases)->contains('nom', $d->phase))->pluck('id_entree')->map(fn ($v) => (int) $v)->all();
        foreach ($entrees as $e) {
            if (! in_array((int) $e->id, $placees, true) && ($p = self::phaseDe((string) $e->moment, $phases)) !== null) {
                $plan[$p][] = [['entree' => (string) $e->id, 'quantite' => '']];
            }
        }

        return $plan;
    }

    /**
     * @param  list<array{nom: string}>  $phases
     * @return array<int, list<list<array{entree: string, quantite: string}>>>
     */
    public function plan(Reservation $c, array $phases): array
    {
        return self::planDe($phases, $this->entrees($c), DB::table('reservation_distributions')->where('id_reservation', $c->id)->orderBy('ordre')->orderBy('id')->get());
    }

    /**
     * Enregistre en une fois les entrées et leur distribution.
     *
     * $plan : [phase => [étape => [['id' => '12' ou '', 'quantite' => '40', 'nature' => 'Jus'], …]]] ; même étape = en même temps.
     * $aPlacer : entrées sans phase reconnue (gardées telles quelles, avec leur ancien moment).
     * $complet (administration) : modifie et supprime les entrées ; sinon (chef d'équipe) : ajoute et place seulement.
     * Le moment de chaque entrée placée devient le nom de sa phase. Les lignes sans quantité ni nature sont ignorées.
     *
     * @param  list<array{nom: string}>  $phases
     */
    public function enregistrerTout(Reservation $c, array $phases, array $plan, array $aPlacer, Utilisateur $par, bool $complet): void
    {
        $existantes = $this->entrees($c);
        $auteur = mb_substr($par->nom ?: $par->email, 0, 100);
        $propre = fn ($i) => [mb_substr(trim((string) ($i['quantite'] ?? '')), 0, 50), mb_substr(trim((string) ($i['nature'] ?? '')), 0, 255)];

        DB::transaction(function () use ($c, $phases, $plan, $aPlacer, $complet, $existantes, $auteur, $propre, $par) {
            $gardees = [];
            $ajoutees = 0;
            // une entrée : mise à jour (administration) ou ajoutée ; renvoie son id, null si la ligne est vide
            $garder = function (array $i, ?string $moment) use ($c, $complet, $existantes, $auteur, $propre, &$gardees, &$ajoutees): ?int {
                [$qte, $nature] = $propre($i);
                $id = (int) ($i['id'] ?? 0);
                if ($id && $existantes->has($id)) {
                    $maj = $moment !== null ? ['moment' => $moment] : [];
                    if ($complet && $qte !== '' && $nature !== '') {
                        $maj += ['quantite' => $qte, 'nature' => $nature];
                    }
                    if ($maj) {
                        DB::table('reservation_entrees')->where('id', $id)->update($maj);
                    }

                    return $gardees[] = $id;
                }
                if ($qte === '' || $nature === '') {
                    return null;
                }
                $ajoutees++;

                return $gardees[] = DB::table('reservation_entrees')->insertGetId(['id_reservation' => $c->id, 'quantite' => $qte, 'nature' => $nature,
                    'moment' => $moment ?? '', 'ajoute_par' => $auteur, 'date_ajout' => now()]);
            };

            $lignes = [];
            foreach ($phases as $p => $phase) {
                $ordre = 0;
                foreach (array_slice(array_values((array) ($plan[$p] ?? [])), 0, self::MAX_PAR_PHASE) as $ensemble) {
                    $ids = array_values(array_filter(array_map(fn ($i) => $garder((array) $i, $phase['nom']), (array) $ensemble)));
                    if (! $ids) {
                        continue;
                    }
                    $ordre++;
                    foreach ($ids as $id) {
                        $lignes[] = ['id_reservation' => $c->id, 'id_entree' => $id, 'phase' => mb_substr($phase['nom'], 0, 60), 'ordre' => $ordre,
                            'quantite' => null, 'modifie_par' => $auteur, 'created_at' => now(), 'updated_at' => now()];
                    }
                }
            }
            foreach ($aPlacer as $i) {
                $garder((array) $i, null);
            }
            // l'administration retire les entrées enlevées ; le chef ne retire rien
            $retirees = $existantes->keys()->map(fn ($v) => (int) $v)->diff($gardees);
            if ($complet && $retirees->isNotEmpty()) {
                DB::table('reservation_entrees')->whereIn('id', $retirees->all())->delete();
            }
            DB::table('reservation_distributions')->where('id_reservation', $c->id)->delete();
            if ($lignes) {
                DB::table('reservation_distributions')->insert($lignes);
            }
            $this->historique->noter($c, $par, 'Entrées du couple et leur distribution enregistrées'
                .($ajoutees ? " ({$ajoutees} ajoutée".($ajoutees > 1 ? 's' : '').')' : '').($complet && $retirees->isNotEmpty() ? ', '.$retirees->count().' retirée(s)' : '').'.');
        });
    }
}
