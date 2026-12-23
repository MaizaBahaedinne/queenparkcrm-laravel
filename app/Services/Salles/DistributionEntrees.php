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

    /**
     * Plan enregistré ; s'il n'y en a pas encore, une proposition : chaque entrée dont le « moment » porte le nom
     * d'une phase y est placée, chacune à son tour.
     *
     * @param  list<array{nom: string}>  $phases
     * @return array<int, list<list<array{entree: string, quantite: string}>>>
     */
    public function plan(Reservation $c, array $phases): array
    {
        $entrees = $this->entrees($c);
        $lignes = DB::table('reservation_distributions')->where('id_reservation', $c->id)->orderBy('ordre')->orderBy('id')->get()
            ->filter(fn ($d) => $entrees->has($d->id_entree));
        $plan = [];
        foreach ($phases as $p => $phase) {
            $plan[$p] = $lignes->where('phase', $phase['nom'])->groupBy('ordre')->values()
                ->map(fn ($ensemble) => $ensemble->map(fn ($d) => ['entree' => (string) $d->id_entree, 'quantite' => (string) $d->quantite])->values()->all())
                ->all();
        }
        if ($lignes->isEmpty()) {
            $cle = fn (string $t) => Str::of($t)->ascii()->lower()->squish()->toString();
            foreach ($entrees as $e) {
                $p = collect($phases)->search(fn ($ph) => $cle((string) $e->moment) !== '' && $cle($ph['nom']) === $cle((string) $e->moment));
                if ($p !== false) {
                    $plan[$p][] = [['entree' => (string) $e->id, 'quantite' => '']];
                }
            }
        }

        return $plan;
    }

    /**
     * Enregistre le plan : les entrées inconnues ou vides et les étapes vides sont ignorées.
     *
     * @param  list<array{nom: string}>  $phases
     */
    public function enregistrer(Reservation $c, array $phases, array $plan, Utilisateur $par): void
    {
        $entrees = $this->entrees($c);
        $lignes = [];
        foreach ($phases as $p => $phase) {
            $ordre = 0;
            foreach (array_slice(array_values((array) ($plan[$p] ?? [])), 0, self::MAX_PAR_PHASE) as $ensemble) {
                $items = collect((array) $ensemble)->filter(fn ($i) => $entrees->has((int) ($i['entree'] ?? 0)))->values();
                if ($items->isEmpty()) {
                    continue;
                }
                $ordre++;
                foreach ($items as $i) {
                    $lignes[] = ['id_reservation' => $c->id, 'id_entree' => (int) $i['entree'], 'phase' => mb_substr($phase['nom'], 0, 60), 'ordre' => $ordre,
                        'quantite' => mb_substr(trim((string) ($i['quantite'] ?? '')), 0, 50) ?: null,
                        'modifie_par' => mb_substr($par->nom ?: $par->email, 0, 100), 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        DB::transaction(function () use ($c, $lignes, $par) {
            DB::table('reservation_distributions')->where('id_reservation', $c->id)->delete();
            if ($lignes) {
                DB::table('reservation_distributions')->insert($lignes);
            }
            $this->historique->noter($c, $par, 'Organisation de la distribution des entrées.');
        });
    }
}
