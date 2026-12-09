<?php

namespace App\Livewire\Salles;

use App\Exceptions\RegleMetier;
use App\Models\CompteClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use App\Services\JourJ\JourJService;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Services\WhatsApp\FileMessages;
use App\Services\WhatsApp\Notifications;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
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
        return Reservation::with('compteClient')->findOrFail($this->contratId);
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
            'entrees' => $this->lignes = $jourJ->entrees($r)->map(fn ($e) => ['id' => $e->id, 'quantite' => (string) $e->quantite, 'nature' => (string) $e->nature, 'moment' => (string) $e->moment])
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
            ? session()->now('succes', "L'équipe des serveurs est enregistrée.") : session()->now('succes', 'Équipe inchangée.');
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

    /** Crée le compte de l'espace client, ou donne un nouveau mot de passe ; prépare le message WhatsApp. */
    public function donnerAcces(AccesEspaceClient $acces, FileMessages $file, Historique $historique): void
    {
        $this->exigerModification();
        $r = $this->contrat;
        $existait = $r->compteClient !== null;
        [$identifiant, $mdp] = $acces->creerOuReinitialiser($r);
        $bloc = AccesEspaceClient::bloc($identifiant, $mdp);
        $message = $file->texte('acces_client', ['client' => Notifications::nomClient($r), 'acces' => $bloc]) ?? trim($bloc);
        $tel = Telephone::whatsappAncien(Notifications::telClient($r));
        $historique->noter($r, $this->moi(), ($existait ? 'Nouveau mot de passe espace client' : 'Compte espace client créé')." (identifiant : $identifiant).");
        $this->acces = ['identifiant' => $identifiant, 'mdp' => $mdp, 'tel' => $tel,
            'web' => $tel ? FileMessages::lien($tel, $message) : null, 'app' => $tel ? FileMessages::lien($tel, $message, 'app') : null];
        unset($this->contrat);
    }

    public function activerCompte(bool $actif, Historique $historique): void
    {
        $this->exigerModification();
        $compte = CompteClient::where('id_reservation', $this->contratId)->firstOrFail();
        $compte->forceFill(['actif' => $actif])->save();
        $historique->noter($this->contrat, $this->moi(), $actif ? 'Espace client réactivé.' : 'Espace client désactivé.');
        unset($this->contrat);
    }

    public function render(JourJService $jourJ)
    {
        $r = $this->contrat;

        return view('livewire.salles.jour-j', [
            'equipe' => $jourJ->equipe($r),
            'entrees' => $jourJ->entrees($r),
            'evaluation' => $jourJ->evaluation($r),
            'avis' => DB::table('clients_avis')->where('id_reservation', $r->id)->first(),
            'tousServeurs' => $this->fenetre === 'equipe' ? DB::table('serveurs')->orderBy('nom')->get(['id', 'nom', 'poste', 'type_employe']) : collect(),
        ]);
    }
}
