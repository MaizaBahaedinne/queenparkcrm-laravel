<?php

namespace App\Livewire\Limousine;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\ClientExterne;
use App\Livewire\Concerns\ModePreReservation;
use App\Livewire\Limousine\Concerns\ChampsTrajet;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\LimousineService;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * Nouvelle réservation de la limousine (ancien ajouter_limousine.php et ajout depuis voir_contrat.php).
 *  - client externe : date, client et trajet complets ;
 *  - ?contrat=ID : la limousine suit le contrat de salle (date, client et arrivée repris du contrat) ;
 *  - ?express=1 : dernière minute, le strict minimum (passager : nom et téléphone) ; à compléter ensuite,
 *    pas de contrat tant qu'elle est express. Jamais avec un contrat de salle (réservation normale).
 * Sans contrat de salle, la course peut être commandée par un partenaire apporteur (hôtel, agence…).
 */
#[Title('Nouvelle réservation limousine')]
class Nouvelle extends Component
{
    use ChampsTrajet, ClientExterne, ModePreReservation;

    #[Url(as: 'date')]
    public string $date_reservation = '';

    #[Locked]
    public ?int $contratId = null;

    public string $avance = '0';

    #[Url(as: 'express')]
    public bool $express = false;

    /** Partenaire apporteur qui commande (vide : aucun). */
    #[Url(as: 'partenaire')]
    public string $id_apporteur = '';

    /** passager | partenaire */
    public string $paye_par = 'passager';

    public function mount(): void
    {
        $this->authorize('gerer');
        $u = $this->utilisateur();
        $this->contratId = request()->integer('contrat') ?: null;

        if ($this->contratId) {
            abort_unless($u->peutVoirUne(['salle', 'limousine']), 403);
            $c = $this->contrat;
            abort_unless($c && $c->type_service === 'salle', 404);
            if ($c->estAnnulee()) {
                session()->flash('erreur', 'Ce contrat est annulé : on ne peut plus y ajouter de limousine.');
                $this->redirectRoute('contrats.fiche', $c, navigate: true);

                return;
            }
            if ($existante = $c->services()->deType('limousine')->actives()->first()) {
                session()->flash('succes', 'Ce contrat a déjà une limousine : la voici.');
                $this->redirectRoute('limousine.fiche', $existante, navigate: true);

                return;
            }
            $this->date_reservation = $c->date_reservation->toDateString();
        } else {
            abort_unless($u->peutVoir('limousine'), 403);
            if ($this->date_reservation && (! strtotime($this->date_reservation) || $this->date_reservation < today()->toDateString())) {
                $this->date_reservation = '';
            }
            // ?debut=HH:MM : heure venue de la page Disponibilité
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) request()->query('debut'))) {
                $this->heure_debut = (string) request()->query('debut');
            }
        }
        $this->normaliserModePre();
        if ($this->contratId || $this->estPreReservation()) {
            $this->express = false;
        }
        if ($this->contratId || ! PartenaireApporteur::where('actif', true)->whereKey((int) $this->id_apporteur)->exists()) {
            $this->id_apporteur = '';
        }
    }

    /** Express : seulement sans contrat de salle et hors pré-réservation. */
    public function estExpress(): bool
    {
        return $this->express && ! $this->contratId && ! $this->estPreReservation();
    }

    #[Computed]
    public function apporteurs()
    {
        return PartenaireApporteur::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'type']);
    }

    #[Computed]
    public function contrat(): ?Reservation
    {
        return $this->contratId ? Reservation::with('salle')->find($this->contratId) : null;
    }

    /** Courses déjà prévues le jour choisi (aide au choix de l'heure). */
    #[Computed]
    public function coursesDuJour()
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date_reservation)) {
            return collect();
        }

        return app(LimousineService::class)->coursesDuJour($this->date_reservation);
    }

    public function enregistrer(LimousineService $service)
    {
        $this->authorize('gerer');
        $contrat = $this->contrat;
        $regles = $this->reglesTrajet($contrat !== null) + ($this->estPreReservation() ? [] : ['avance' => ['required', 'numeric', 'min:0', 'lte:prix_total']]);
        $express = $this->estExpress();
        if (! $contrat) {
            $regles += ['date_reservation' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]
                + ($express ? $this->reglesPassager() : $this->reglesClientExterne())
                + ['id_apporteur' => ['nullable', Rule::exists('partenaires_apporteurs', 'id')->where('actif', true)], 'paye_par' => ['required', Rule::in(['passager', 'partenaire'])]];
        }
        if ($this->estPreReservation()) {
            $regles = $this->reglesPre() + $regles;
        }
        $this->validate($regles, [], $this->nomsChampsTrajet() + $this->nomsChampsClient() + ['id_apporteur' => 'partenaire']);

        $d = [
            'heure_debut' => $this->heure_debut,
            'trajet' => $this->trajet(),
            'prix_total' => $this->prix_total,
            'avance' => $this->avance,
        ] + $this->donneesPre();
        if (! $contrat) {
            $client = $express ? [
                'prenom_client' => $this->prenom_client, 'nom_client' => $this->nom_client,
                'telephone' => Telephone::avecNom($this->telephones[1]['numero'], ''),
            ] : $this->donneesClientExterne();
            if ($client === null) {
                return null;
            }
            $d += ['date_reservation' => $this->date_reservation, 'express' => $express, 'id_apporteur' => $this->id_apporteur ?: null, 'paye_par' => $this->paye_par] + $client;
        }

        try {
            $limo = $service->creer($d, $this->utilisateur(), $contrat);
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'heure_debut' : $e->champ, $e->getMessage());
            unset($this->coursesDuJour);

            return null;
        } catch (RuntimeException $e) {
            $this->addError('heure_debut', $e->getMessage());

            return null;
        }

        if ($this->estPreReservation()) {
            session()->flash('succes', 'Pré-réservation limousine enregistrée : départ à '.substr($this->heure_debut, 0, 5).'.');

            return $this->retourVers === 'dispo' ? $this->retourDisponibilite($limo) : $this->redirectRoute('limousine.fiche', $limo, navigate: true);
        }
        session()->flash('succes', ($express ? 'Limousine express réservée (à compléter)' : 'Limousine réservée').' : prise en charge à '.substr($this->heure_debut, 0, 5).'. Le chauffeur est prévenu.');

        return $contrat
            ? $this->redirectRoute('contrats.fiche', $contrat, navigate: true)
            : $this->redirectRoute('limousine.fiche', $limo, navigate: true);
    }

    /** @return array<string, mixed> passager d'une réservation express : nom et téléphone */
    protected function reglesPassager(): array
    {
        return [
            'prenom_client' => ['nullable', 'string', 'max:100'],
            'nom_client' => ['required', 'string', 'max:100'],
            'telephones.1.numero' => ['required', function ($attr, $valeur, $echec) {
                if (! Telephone::estTunisienValide($valeur)) {
                    $echec('Numéro tunisien : 8 chiffres (ex. 22 123 456), avec ou sans +216.');
                }
            }],
        ];
    }

    protected function arriveeALaSalle(): bool
    {
        return $this->contratId !== null;
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.limousine.nouvelle');
    }
}
