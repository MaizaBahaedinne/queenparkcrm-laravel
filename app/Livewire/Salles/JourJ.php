<?php

namespace App\Livewire\Salles;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use App\Services\JourJ\JourJService;
use App\Services\Salles\DistributionEntrees;
use App\Services\Salles\PlanningSoiree;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Services\WhatsApp\FileMessages;
use App\Services\WhatsApp\Notifications;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Bloc « Jour J » de la fiche d'un contrat de salle : équipe des serveurs, entrées, évaluation & décharge,
 * compte de l'espace client (ancien voir_contrat.php). Une fenêtre à la fois s'ouvre au-dessus de la fiche.
 */
class JourJ extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $contratId;

    /** section : bloc « Jour J » · entete : boutons empilés dans l'en-tête de la fiche (comme l'ancien voir_contrat.php) */
    #[Locked]
    public string $affichage = 'section';

    /** equipe · entrees · evaluation · decharge · compte */
    public ?string $fenetre = null;

    public array $serveurs = [];

    /** @var list<array{id: ?int, quantite: string, nature: string, moment: string}> */
    public array $lignes = [];

    public int $noteSalle = 5;

    public int $noteService = 5;

    public string $receptionnaire = '';

    /** Lien du réceptionnaire avec les mariés (JourJService::RELATIONS) */
    public string $relation = '';

    public string $remarque = '';

    /** [id entrée => [consommee, retournee]] */
    public array $bilan = [];

    public $photo = null;

    /** Accès donnés au client (affichés une seule fois) */
    public ?array $acces = null;

    public function mount(int $contratId, string $affichage = 'section'): void
    {
        $this->contratId = $contratId;
        $this->affichage = in_array($affichage, ['section', 'entete'], true) ? $affichage : 'section';
    }

    /** L'en-tête de la fiche (équipe, notes) se met à jour. */
    private function prevenirFiche(): void
    {
        $this->dispatch('jour-j-modifie');
    }

    #[Computed]
    public function contrat(): Reservation
    {
        return Reservation::findOrFail($this->contratId);
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    public function peutModifier(): bool
    {
        return ! $this->contrat->estAnnulee() && ! $this->contrat->estPreContrat() && $this->moi()->peutVoir('salle') && ! $this->moi()->estPartenaire();
    }

    private function exigerModification(): void
    {
        abort_unless($this->peutModifier(), 403);
    }

    /** Entrées modifiées dans « Entrées & distribution » : les compteurs suivent. */
    #[On('distribution-modifiee')]
    public function rafraichir(): void {}

    public function ouvrir(string $fenetre, JourJService $jourJ): void
    {
        $this->resetValidation();
        $this->reset('photo');
        if ($fenetre !== 'decharge') {
            $this->exigerModification();
        }
        $r = $this->contrat;
        match ($fenetre) {
            'equipe' => $this->serveurs = $jourJ->equipe($r)->pluck('id')->map(fn ($v) => (string) $v)->all(),
            // le moment d'une entrée = une phase de la soirée (la même que sur le planning)
            'entrees' => $this->lignes = $jourJ->entrees($r)->map(fn ($e) => ['id' => $e->id, 'quantite' => (string) $e->quantite, 'nature' => (string) $e->nature,
                'moment' => DistributionEntrees::nomPhase((string) $e->moment, app(PlanningSoiree::class)->phases($r))])
                ->push(['id' => null, 'quantite' => '', 'nature' => '', 'moment' => ''])->all(),
            'evaluation' => $this->chargerEvaluation($jourJ),
            'decharge', 'compte' => null,
            default => abort(404),
        };
        $this->fenetre = $fenetre;
    }

    private function chargerEvaluation(JourJService $jourJ): void
    {
        $r = $this->contrat;
        $e = $jourJ->evaluation($r);
        $this->noteSalle = $e?->note_salle ?: 5;
        $this->noteService = $e?->note_service ?: 5;
        $this->receptionnaire = (string) $e?->nom_receptionnaire;
        $this->relation = (string) $e?->relation_receptionnaire;
        $this->remarque = (string) $e?->remarque;
        $this->bilan = $jourJ->entrees($r)->mapWithKeys(fn ($x) => [$x->id => ['consommee' => (string) $x->quantite_consommee, 'retournee' => (string) $x->quantite_restante]])->all();
    }

    public function fermer(): void
    {
        $this->fenetre = null;
        $this->acces = null;
        $this->resetValidation();
    }

    public function ajouterLigne(): void
    {
        $this->lignes[] = ['id' => null, 'quantite' => '', 'nature' => '', 'moment' => ''];
    }

    public function retirerLigne(int $i): void
    {
        unset($this->lignes[$i]);
        $this->lignes = array_values($this->lignes);
    }

    public function enregistrerEquipe(JourJService $jourJ): void
    {
        $this->exigerModification();
        $jourJ->affecter($this->contrat, array_map('intval', $this->serveurs), $this->moi())
            ? session()->now('succes', "L'équipe de service est enregistrée.") : session()->now('succes', 'Équipe inchangée.');
        $this->fermer();
        $this->prevenirFiche();
    }

    public function enregistrerEntrees(JourJService $jourJ): void
    {
        $this->exigerModification();
        $this->validate(['lignes.*.quantite' => ['nullable', 'string', 'max:50'], 'lignes.*.nature' => ['nullable', 'string', 'max:255'], 'lignes.*.moment' => ['nullable', 'string', 'max:50']],
            attributes: ['lignes.*.quantite' => 'quantité', 'lignes.*.nature' => 'nature', 'lignes.*.moment' => 'moment']);
        foreach ($this->lignes as $i => $l) {
            if ((trim($l['quantite']) === '') !== (trim($l['nature']) === '')) {
                $this->addError("lignes.$i.".(trim($l['quantite']) === '' ? 'quantite' : 'nature'), 'Mettez la quantité et la nature.');

                return;
            }
        }
        $jourJ->enregistrerEntrees($this->contrat, $this->lignes, $this->moi());
        session()->now('succes', 'Entrées enregistrées.');
        $this->fermer();
        $this->prevenirFiche();
    }

    public function enregistrerEvaluation(JourJService $jourJ): void
    {
        $this->exigerModification();
        $this->validate([
            'noteSalle' => ['required', 'integer', 'between:1,5'], 'noteService' => ['required', 'integer', 'between:1,5'],
            'receptionnaire' => ['required', 'string', 'max:255'], 'relation' => ['required', 'in:'.implode(',', array_keys(JourJService::RELATIONS))], 'remarque' => ['nullable', 'string', 'max:'.JourJService::LONGUEUR_REMARQUE],
            'bilan.*.consommee' => ['nullable', 'string', 'max:50'], 'bilan.*.retournee' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], attributes: ['receptionnaire' => 'nom du réceptionnaire', 'relation' => 'relation avec les mariés', 'photo' => 'photo']);
        try {
            $jourJ->evaluer($this->contrat, ['note_salle' => $this->noteSalle, 'note_service' => $this->noteService, 'nom_receptionnaire' => $this->receptionnaire, 'relation_receptionnaire' => $this->relation, 'remarque' => $this->remarque],
                $this->bilan, $this->photo, $this->moi());
        } catch (RegleMetier $e) {
            $this->addError(['note_salle' => 'noteSalle', 'note_service' => 'noteService', 'nom_receptionnaire' => 'receptionnaire', 'relation_receptionnaire' => 'relation'][$e->champ] ?? $e->champ, $e->getMessage());

            return;
        }
        session()->now('succes', 'Évaluation & décharge enregistrées. Le couple la retrouve dans son espace client.');
        $this->fenetre = 'decharge';
        $this->reset('photo');
        $this->prevenirFiche();
    }

    /** Prépare le message WhatsApp « accès à l'espace client » : adresse, numéro et code d'accès de ce numéro. */
    public function donnerAcces(AccesEspaceClient $acces, FileMessages $file, Historique $historique): void
    {
        $this->exigerModification();
        $r = $this->contrat;
        $compte = $acces->comptePrincipal($r, Notifications::telClient($r));
        $bloc = AccesEspaceClient::bloc($compte);
        $message = $file->texte('acces_client', ['client' => Notifications::nomClient($r), 'acces' => $bloc]) ?? trim($bloc);
        $tel = Telephone::whatsappAncien(Notifications::telClient($r));
        $historique->noter($r, $this->moi(), 'Invitation à l\'espace client préparée'.($compte ? ' (numéro '.$compte->telephone.').' : '.'));
        $this->acces = ['tel' => $tel, 'web' => $tel ? FileMessages::lien($tel, $message) : null, 'app' => $tel ? FileMessages::lien($tel, $message, 'app') : null];
    }

    /** Nouveau code d'accès pour un numéro du contrat (l'ancien ne marche plus). */
    public function nouveauCode(string $telephone, AccesEspaceClient $acces, Historique $historique): void
    {
        $this->exigerModification();
        abort_unless($acces->comptes($this->contrat)->contains('telephone', $telephone), 404);
        if ($acces->nouveauCode($telephone)) {
            $historique->noter($this->contrat, $this->moi(), "Espace client : nouveau code d'accès pour le $telephone.");
            $this->acces = null;
            session()->now('succes', "Nouveau code créé pour le $telephone : l'ancien ne marche plus.");
        }
    }

    public function activerCompte(bool $actif, Historique $historique): void
    {
        $this->exigerModification();
        $this->contrat->forceFill(['espace_client_ferme' => ! $actif])->save();
        $historique->noter($this->contrat, $this->moi(), $actif ? 'Espace client réactivé.' : 'Espace client fermé pour ce contrat.');
        unset($this->contrat);
    }

    public function render(JourJService $jourJ, AccesEspaceClient $acces)
    {
        $r = $this->contrat;

        return view('livewire.salles.jour-j', [
            'comptes' => $acces->comptes($r),
            'equipe' => $jourJ->equipe($r),
            'entrees' => $jourJ->entrees($r),
            'evaluation' => $jourJ->evaluation($r),
            'avis' => DB::table('clients_avis')->where('id_reservation', $r->id)->first(),
            'tousServeurs' => $this->fenetre === 'equipe' ? JourJService::personnelDeService() : collect(),
            'phases' => $this->fenetre === 'entrees' ? app(PlanningSoiree::class)->phases($r) : [],
        ]);
    }
}
