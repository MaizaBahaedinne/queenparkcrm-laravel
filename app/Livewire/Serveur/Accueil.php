<?php

namespace App\Livewire\Serveur;

use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\JourJ\JourJService;
use App\Services\Messages\MessagesClientsService;
use App\Support\Interfaces;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Accueil d'un compte serveur (ancien dashboard_serveur.php) : ses soirées à venir.
 * En haut, les notes importantes des couples pour ses soirées. Le chef d'équipe choisit aussi l'équipe de chaque soirée.
 */
#[Layout('layouts.serveur')]
class Accueil extends Component
{
    /** Jours couverts par les « Notes importantes » de l'accueil. */
    public const JOURS_NOTES = 60;

    /** Soirée dont le chef choisit l'équipe */
    #[Locked]
    public ?int $equipePour = null;

    public array $choisis = [];

    public function mount(): void
    {
        // super admin : aperçu de l'espace d'un serveur choisi (menu « Changer d'interface »)
        abort_unless($this->moi()->estServeur() || $this->moi()->estSuperAdmin(), 403);
    }

    /** Super admin : voir l'espace de ce serveur. */
    public function apercu(int $id): void
    {
        abort_unless($this->moi()->estSuperAdmin(), 403);
        session([Interfaces::APERCU_SERVEUR => Serveur::findOrFail($id)->id]);
        unset($this->fiche);
    }

    /** Super admin : choisir un autre serveur. */
    public function changerApercu(): void
    {
        abort_unless($this->moi()->estSuperAdmin(), 403);
        session()->forget(Interfaces::APERCU_SERVEUR);
        $this->equipePour = null;
        unset($this->fiche);
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    #[Computed]
    public function fiche(): ?Serveur
    {
        return app(EspaceServeurService::class)->fiche($this->moi());
    }

    private function exigerChef(): void
    {
        abort_unless($this->fiche?->estChef() && ! $this->fiche->estPersonnelMensuel(), 403);
    }

    public function ouvrirEquipe(int $id, JourJService $jourJ): void
    {
        $this->exigerChef();
        $r = Reservation::where('type_service', 'salle')->actives()->contrats()->findOrFail($id);
        $this->choisis = $jourJ->equipe($r)->pluck('id')->map(fn ($v) => (string) $v)->all();
        $this->equipePour = $r->id;
    }

    public function fermer(): void
    {
        $this->equipePour = null;
        $this->choisis = [];
    }

    public function enregistrerEquipe(JourJService $jourJ): void
    {
        $this->exigerChef();
        $r = Reservation::where('type_service', 'salle')->actives()->contrats()->findOrFail((int) $this->equipePour);
        $jourJ->affecter($r, array_map('intval', $this->choisis), $this->moi());
        session()->now('succes', "L'équipe de {$r->noms_maries} est enregistrée.");
        $this->fermer();
    }

    /** « C'est bon » sur une demande importante d'aujourd'hui (chef d'équipe). */
    public function fait(int $id, MessagesClientsService $messages): void
    {
        $this->exigerChef();
        $m = MessageClient::findOrFail($id);
        $messages->regler($m, $this->moi()->nom ?: $this->moi()->email);
    }

    public function render(EspaceServeurService $espace, MessagesClientsService $messages)
    {
        $fiche = $this->fiche;
        $profil = $espace->profil($fiche);
        $chef = $profil === 'chef';

        $apercu = $this->moi()->estSuperAdmin();
        if ($apercu && ! $fiche) {
            return view('livewire.serveur.choix-apercu', ['personnel' => JourJService::personnelDeService()])->title('Espace serveur');
        }

        $soirees = $espace->soirees($fiche);

        return view('livewire.serveur.accueil', [
            'apercu' => $apercu ? $fiche : null,
            'profil' => $profil,
            'soirees' => $soirees,
            // notes importantes des couples (service « salle ») pour ses prochaines soirées
            'notes' => $messages->notesDuService($soirees->filter(fn (Reservation $r) => $r->date_reservation->lte(today()->addDays(self::JOURS_NOTES))),
                'salle', fn (Reservation $r) => route('serveur.soiree', $r->id)),
            'tousServeurs' => $chef && $this->equipePour ? JourJService::personnelDeService() : collect(),
        ])->title('Mes soirées');
    }
}
