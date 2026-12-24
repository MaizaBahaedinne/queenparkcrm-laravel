<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Reservation;
use App\Services\Factures\FactureService;
use App\Services\JourJ\JourJService;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Documents & paiements de TOUS les contrats du client, rangés par type de service (salle, limousine, troupe,
 * artiste, photographe) puis par contrat (un service lié a son propre contrat) : échéancier, paiements, documents.
 */
#[Layout('layouts::client')]
#[Title('Documents & paiements')]
class Documents extends Component
{
    use ContratOuvert;

    public const ORDRE = ['salle', 'limousine', 'troupe', 'prestation', 'photographe'];

    /**
     * Type de service → contrats (chacun : contrat, contrat de salle s'il est lié, chiffres, paiements, documents).
     *
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    #[Computed]
    public function groupes(): Collection
    {
        $principaux = $this->mesContrats();
        $tous = $principaux->flatMap(fn (Reservation $r) => collect([[$r, null]])->concat($r->services->map(fn ($s) => [$s, $r])));
        $paiements = DB::table('paiements')->whereIn('id_reservation', $tous->map(fn ($x) => $x[0]->id))
            ->orderBy('date_paiement')->orderBy('id')->get(['id_reservation', 'montant', 'date_paiement'])->groupBy('id_reservation');

        return $tous->map(function (array $x) use ($paiements) {
            [$r, $parent] = $x;
            $annule = $r->estAnnulee();
            $total = $annule ? 0.0 : round((float) $r->prix_total, 3);
            $paye = round((float) $r->avance, 3);
            $base = $parent ?? $r;

            return [
                'contrat' => $r, 'parent' => $parent, 'annule' => $annule, 'total' => $total, 'paye' => $paye,
                'reste' => $annule ? 0.0 : max(0, round($total - $paye, 3)),
                'date_limite' => $base->estPreContrat() && $base->date_limite ? Carbon::parse($base->date_limite) : $base->date_reservation->copy()->subDays(30),
                'paiements' => $paiements->get($r->id, collect()),
                'documents' => $annule ? [] : $this->documentsDe($r),
            ];
        })
            // À venir d'abord (le plus proche en premier), puis les passés (le plus récent en premier)
            ->sortBy(fn ($x) => $x['contrat']->date_reservation->gte(today())
                ? '0'.$x['contrat']->date_reservation->format('Ymd')
                : '1'.(99999999 - (int) $x['contrat']->date_reservation->format('Ymd')))
            ->groupBy(fn ($x) => $x['contrat']->type_service)
            ->sortBy(fn ($v, $type) => array_search($type, self::ORDRE, true));
    }

    /** Reste à payer sur tous les contrats. */
    #[Computed]
    public function resteTotal(): float
    {
        return round($this->groupes->flatten(1)->sum('reste'), 3);
    }

    /** @return list<array{titre: string, icone: string, url: string}> */
    private function documentsDe(Reservation $r): array
    {
        $liste = [];
        $ajouter = function (string $doc, string $titre, string $icone) use ($r, &$liste): void {
            $liste[] = ['titre' => $titre, 'icone' => $icone, 'url' => route('client.document', [$r->id, $doc])];
        };
        if ($r->type_service === 'salle') {
            if ($r->estPreContrat()) {
                $ajouter('devis', 'Devis', 'bi-file-earmark-text');
            } else {
                if (round((float) $r->avance, 3) >= (float) config('queenpark.salles.avance_min_contrat')) {
                    $ajouter('location', 'Contrat de location', 'bi-file-earmark-check');
                }
                if (FactureService::de($r)) { // établie sur demande seulement
                    $ajouter('facture', 'Facture', 'bi-receipt-cutoff');
                }
            }
            if ((float) $r->avance > 0) {
                $ajouter('recu', 'Reçu de paiement', 'bi-receipt');
            }
            if (app(JourJService::class)->evaluation($r)) {
                $ajouter('decharge', 'Évaluation & Décharge de Responsabilité', 'bi-clipboard-check');
            }

            return $liste;
        }
        // limousine express : pas de contrat tant qu'elle n'est pas complétée
        if (! $r->estExpress()) {
            $ajouter('contrat', 'Contrat '.Format::service($r->type_service), 'bi-file-earmark-check');
        }
        if ((float) $r->avance > 0) {
            $ajouter('recu', 'Reçu de paiement', 'bi-receipt');
        }

        return $liste;
    }

    public function render()
    {
        return view('livewire.client.documents');
    }
}
