<?php

namespace App\Livewire\Personnel;

use App\Livewire\AlerteJourJ;
use App\Models\Reservation;
use App\Services\Messages\MessagesClientsService;
use App\Services\Personnel\StatistiquesTableauDeBord;
use App\Support\LienReservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📊 Tableau de bord (ancien dashboard.php) : cartes du haut, demandes importantes d'aujourd'hui et de demain,
 * planning de la semaine, source clients, performance, pré-réservations, pics de vente,
 * évolution mensuelle des contrats (clic = liste) et origine des clients (wilayas).
 */
#[Title('Tableau de bord')]
class TableauDeBord extends Component
{
    #[Url]
    public int $annee = 0;

    #[Url]
    public int $semaine = 0;

    #[Url(as: 'date')]
    public string $datePlanning = '';

    /** Liste ouverte depuis le graphique : statut, année, mois. */
    public ?array $liste = null;

    public function mount(): void
    {
        if ($this->annee < 2000 || $this->annee > 2100) {
            $this->annee = (int) date('Y');
        }
        $this->updatedDatePlanning();
    }

    /** 🔎 Aller à une date : on affiche la semaine qui la contient. */
    public function updatedDatePlanning(): void
    {
        if ($this->datePlanning === '') {
            return;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->datePlanning) || ! strtotime($this->datePlanning)) {
            $this->datePlanning = '';

            return;
        }
        $this->semaine = (int) round(today()->startOfWeek(Carbon::MONDAY)->diffInDays(Carbon::parse($this->datePlanning)->startOfWeek(Carbon::MONDAY)) / 7);
    }

    public function changerSemaine(int $pas): void
    {
        $this->semaine = $pas === 0 ? 0 : $this->semaine + ($pas > 0 ? 1 : -1);
        $this->datePlanning = '';
    }

    public function ouvrirListe(string $statut, string $annee, int $mois = 0): void
    {
        abort_unless(in_array($statut, ['paye', 'attente', 'annule'], true), 400);
        abort_unless($annee === 'tout' || ctype_digit($annee), 400);
        abort_unless($mois >= 0 && $mois <= 12, 400);
        $this->liste = ['statut' => $statut, 'annee' => $annee, 'mois' => $mois];
    }

    public function fermerListe(): void
    {
        $this->liste = null;
    }

    #[Computed]
    public function lundi(): Carbon
    {
        return today()->startOfWeek(Carbon::MONDAY)->addWeeks($this->semaine);
    }

    #[Computed]
    public function annees(): array
    {
        return app(StatistiquesTableauDeBord::class)->annees();
    }

    /** Page d'une fête du planning : la pré-réservation se gère depuis sa page, le contrat depuis sa fiche. */
    public function lienFete(Reservation $r): string
    {
        return $r->estPreContrat() && Auth::user()->peutVoir('pre_reservation') ? route('pre-reservations.valider', $r) : route('contrats.fiche', $r);
    }

    public function lienDemande(object $d): string
    {
        return Auth::user()->peutVoir('messages') ? route('messages.discussion', $d->id_reservation) : LienReservation::fiche($d->type_service, $d->id_reservation);
    }

    public function render(StatistiquesTableauDeBord $stats, MessagesClientsService $messages)
    {
        $annees = $this->annees;
        $demandes = [];
        if (AlerteJourJ::visible(Auth::user())) {
            foreach ([[today(), "AUJOURD'HUI", 'rouge'], [today()->addDay(), 'DEMAIN', 'orange']] as [$jour, $libelle, $couleur]) {
                $liste = $messages->demandesDuJour($jour->toDateString())->whereNull('date_regle')->values();
                if ($liste->isNotEmpty()) {
                    $demandes[] = compact('jour', 'libelle', 'couleur', 'liste');
                }
            }
        }
        $mensuel = $stats->evolutionMensuelle();
        $pics = $stats->picsDeVente();
        $anneesPics = array_keys($pics) ?: [(int) date('Y')];

        return view('livewire.personnel.tableau-de-bord', [
            'demandes' => $demandes,
            'cartes' => $stats->cartes($this->annee),
            'jours' => $stats->semaine($this->lundi),
            'pre' => $stats->preReservations(),
            'donnees' => [
                'salles' => $stats->performanceSalles($annees),
                'pics' => $pics,
                'sources' => $stats->sources($annees),
                'wilayas' => $stats->wilayas($annees),
                'mensuel' => $mensuel,
            ],
            'anneesPics' => $anneesPics,
            'anneePics' => in_array($this->annee, $anneesPics, true) ? $this->annee : (in_array((int) date('Y'), $anneesPics, true) ? (int) date('Y') : $anneesPics[0]),
            'anneesGraphique' => array_keys($mensuel) ?: [(int) date('Y')],
            'contrats' => $this->liste ? $stats->contratsDuGraphique($this->liste['statut'], $this->liste['annee'], $this->liste['mois']) : null,
        ]);
    }
}
