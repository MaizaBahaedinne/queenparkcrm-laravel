<?php

namespace App\Livewire\Emails;

use App\Exceptions\RegleMetier;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Services\Email\Emails;
use App\Services\Email\ModelesEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * ✉️ E-mails : écrire un e-mail à un client (contrat) ou à un prospect, ou à n'importe quelle adresse,
 * et voir l'historique des e-mails envoyés. Ouverte depuis la fiche du contrat / du prospect (« Écrire »).
 */
#[Title('E-mails')]
class Page extends Component
{
    use WithPagination;

    #[Url(as: 'contrat')]
    public ?int $idContrat = null;

    #[Url(as: 'prospect')]
    public ?int $idProspect = null;

    public string $recherche = '';

    public string $destinataire = '';

    public string $nom = '';

    public string $sujet = '';

    public string $message = '';

    /** Modèle choisi (email_modeles.id) : remplit le sujet et le message. */
    public string $modeleEmail = '';

    #[Url(as: 'q', except: '')]
    public string $filtre = '';

    public function mount(): void
    {
        $this->authorize('email');
        $this->idContrat ? $this->choisirContrat($this->idContrat) : ($this->idProspect ? $this->choisirProspect($this->idProspect) : null);
    }

    public function choisirContrat(int $id): void
    {
        $c = Reservation::find($id);
        $this->idProspect = null;
        $this->idContrat = $c?->id;
        $this->destinataire = (string) $c?->email;
        $this->nom = $c ? trim($c->nom_complet) : '';
        $this->recherche = '';
        $this->resetErrorBag();
    }

    public function choisirProspect(int $id): void
    {
        $p = Prospect::find($id);
        $this->idContrat = null;
        $this->idProspect = $p?->id;
        $this->destinataire = (string) $p?->email;
        $this->nom = $p ? $p->nomComplet() : '';
        $this->recherche = '';
        $this->resetErrorBag();
    }

    /** Un modèle est choisi : sujet et message remplis avec le contrat ou le prospect choisi. */
    public function updatedModeleEmail(): void
    {
        $m = $this->modeleEmail !== '' ? DB::table('email_modeles')->where('actif', true)->find((int) $this->modeleEmail) : null;
        if ($m) {
            [$this->sujet, $this->message] = ModelesEmail::remplir($m, $this->contrat, $this->prospect);
        }
    }

    /** Écrire à une autre adresse (sans lien avec un contrat ou un prospect). */
    public function retirer(): void
    {
        $this->reset('idContrat', 'idProspect', 'destinataire', 'nom');
    }

    public function updatedFiltre(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function contrat(): ?Reservation
    {
        return $this->idContrat ? Reservation::with('salle')->find($this->idContrat) : null;
    }

    #[Computed]
    public function prospect(): ?Prospect
    {
        return $this->idProspect ? Prospect::find($this->idProspect) : null;
    }

    /** Clients et prospects qui ont une adresse e-mail, trouvés par nom, téléphone ou adresse. */
    #[Computed]
    public function resultats(): array
    {
        $q = trim($this->recherche);
        if (mb_strlen($q) < 2) {
            return ['contrats' => collect(), 'prospects' => collect()];
        }
        $like = '%'.addcslashes($q, '%_\\').'%';
        $filtre = fn ($r, array $champs) => $r->whereNotNull('email')->where('email', '!=', '')
            ->where(fn ($w) => collect($champs)->each(fn ($c) => $w->orWhere($c, 'like', $like)));

        return [
            'contrats' => $filtre(Reservation::query(), ['nom_client', 'prenom_client', 'telephone', 'email', 'noms_maries'])
                ->orderByDesc('date_reservation')->limit(6)->get(['id', 'nom_client', 'prenom_client', 'email', 'date_reservation', 'noms_maries']),
            'prospects' => $filtre(Prospect::query(), ['nom', 'prenom', 'telephone', 'email'])
                ->latest('id')->limit(6)->get(['id', 'nom', 'prenom', 'email', 'statut']),
        ];
    }

    public function envoyer(Emails $emails): void
    {
        $this->authorize('email');
        $this->resetErrorBag();
        try {
            $emails->envoyer($this->destinataire, $this->nom ?: null, $this->sujet, $this->message, Auth::user(), $this->contrat, $this->prospect);
        } catch (RegleMetier $e) {
            $e->champ === 'general' ? session()->now('erreur', $e->getMessage()) : $this->addError($e->champ, $e->getMessage());

            return;
        }
        session()->now('succes', "E-mail envoyé à {$this->destinataire}.");
        $this->reset('sujet', 'message', 'modeleEmail');
        $this->resetPage();
    }

    public function render()
    {
        $q = trim($this->filtre);
        $historique = DB::table('emails_envoyes')
            ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('destinataire', 'like', "%$q%")->orWhere('nom', 'like', "%$q%")->orWhere('sujet', 'like', "%$q%")))
            ->orderByDesc('id')->paginate(20);

        return view('livewire.emails.page', [
            'historique' => $historique,
            'modelesEmail' => DB::table('email_modeles')->where('actif', true)->orderBy('titre')->get(['id', 'titre']),
            'pret' => Emails::pret(Emails::reglages()),
            'expediteur' => Emails::reglages()['adresse'],
            'mois' => DB::table('emails_envoyes')->where('statut', 'envoye')->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }
}
