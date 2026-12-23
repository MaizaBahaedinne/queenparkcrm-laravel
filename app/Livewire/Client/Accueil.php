<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use App\Services\Limousine\SuiviGps;
use App\Services\Salles\PlanningSoiree;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Accueil de l'espace client, dans le style des espaces de service : la fête du jour (ou la prochaine) avec son
 * compte à rebours, la limousine en direct pendant la course, les modules (messagerie, documents & paiements,
 * préparer mon mariage, service après-vente, avis, votre soirée), le planning de la soirée (tous les services
 * sur une ligne de temps) et le planning des événements du numéro (à venir / passés).
 */
#[Layout('layouts::client')]
#[Title('Mon espace')]
class Accueil extends Component
{
    use ContratOuvert;

    /** Planning des événements : avenir | passe */
    public string $vue = 'avenir';

    public function choisirVue(string $vue): void
    {
        $this->vue = $vue === 'passe' ? 'passe' : 'avenir';
    }

    /**
     * Tous les contrats du numéro, chacun à part (services liés compris), par date.
     *
     * @return Collection<int, Reservation>
     */
    #[Computed]
    public function evenements(): Collection
    {
        $contrats = $this->mesContrats();

        return $contrats->concat($contrats->flatMap(fn (Reservation $r) => $r->services->each(fn ($s) => $s->setRelation('contratSalle', $r))))
            ->unique('id')
            ->sortBy(fn (Reservation $r) => $r->date_reservation->toDateString().' '.$r->heure_debut.' '.($r->type_service === 'salle' ? 0 : 1))
            ->values();
    }

    /** Le contrat de salle dont on montre le planning de la soirée : celui du jour, sinon le prochain. */
    #[Computed]
    public function contratPlanning(): ?Reservation
    {
        return $this->evenements->first(fn (Reservation $r) => $r->type_service === 'salle' && ! $r->estAnnulee() && ! $r->estPreContrat()
            && $r->date_reservation->gte(today()));
    }

    /**
     * Limousines du jour (et celles d'hier dont le retour n'est pas fini) : suivies en direct pendant la course.
     *
     * @return Collection<int, Reservation>
     */
    #[Computed]
    public function coursesDuJour(): Collection
    {
        return $this->evenements->filter(fn (Reservation $r) => $r->type_service === 'limousine' && ! $r->estAnnulee()
            && ($r->date_reservation->isToday() || ($r->date_reservation->isYesterday() && now()->lt(SuiviGps::fenetre($r)[1]))))->values();
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function resume(): array
    {
        $contrats = $this->mesContrats();
        $ids = $contrats->pluck('id');
        $tous = $ids->merge($contrats->flatMap(fn (Reservation $r) => $r->services->pluck('id')));
        $actifs = $contrats->reject(fn (Reservation $r) => $r->estAnnulee());
        $prochain = $actifs->filter(fn (Reservation $r) => $r->date_reservation->gte(today()))->sortBy('date_reservation')->first();

        $reste = $actifs->sum(function (Reservation $r) {
            return max(0, (float) $r->reste) + $r->services->reject(fn ($s) => $s->estAnnulee())->sum(fn ($s) => max(0, (float) $s->reste));
        });

        return [
            'salles' => $contrats->where('type_service', 'salle')->values(),
            // Chaque contrat à part : les services seuls et les services liés à un contrat de salle
            'services' => $contrats->where('type_service', '!=', 'salle')
                ->concat($contrats->flatMap(fn (Reservation $r) => $r->services->each(fn ($s) => $s->setRelation('contratSalle', $r))))
                ->sortBy(fn ($r) => $r->date_reservation->toDateString().' '.$r->heure_debut)->values(),
            'prochain' => $prochain,
            'debut' => $prochain ? EspaceClientService::debutFete($prochain) : null,
            'messagesNonLus' => MessageClient::whereIn('id_reservation', $ids)->where('auteur', 'admin')->whereNull('date_vu_client')->count(),
            'savOuvertes' => DB::table('sav_demandes')->whereIn('id_reservation', $tous)->whereIn('statut', ['ouverte', 'en_cours'])->count(),
            'savReponses' => DB::table('sav_demandes')->whereIn('id_reservation', $tous)->where('lu_client', false)->count(),
            'reste' => round($reste, 3),
            'avisAttendus' => $actifs->filter(fn (Reservation $r) => $r->type_service === 'salle' && EspaceClientService::soireeFinie($r))
                ->reject(fn (Reservation $r) => DB::table('clients_avis')->where('id_reservation', $r->id)->exists())->count(),
            'soirees' => $actifs->filter(fn (Reservation $r) => EspaceClientService::jourJOuvert($r) && $r->date_reservation->gte(today()->subDays(2)))->values(),
            'aPreparer' => $actifs->contains(fn (Reservation $r) => $r->type_service === 'salle' && $r->date_reservation->gte(today())),
        ];
    }

    public function ouvrirSoiree(int $id)
    {
        abort_unless($this->compte()->ouvrirContrat($id), 404);

        return $this->redirectRoute('client.soiree', navigate: true);
    }

    public function render(PlanningSoiree $planning)
    {
        return view('livewire.client.accueil', ['planning' => $this->contratPlanning ? $planning->pour($this->contratPlanning) : null]);
    }
}
