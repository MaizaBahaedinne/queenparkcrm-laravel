<?php

namespace App\Livewire\Vitrine;

use App\Models\Artiste;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 🌐 Demande de devis posée dans la page elle-même (une salle, un artiste, le photographe, la limousine) :
 * le visiteur n'a que ses coordonnées et sa date à donner. Devient un prospect « nouveau » du CRM (source « Site web »),
 * avec la page d'origine et le service déjà cochés.
 */
class DemandeDevis extends Component
{
    use AvecLangue, ProtegeLesDemandes;

    public const SUJETS = ['salle', 'artiste', 'photographe', 'limousine'];

    #[Locked]
    public string $sujet = 'salle';

    /** Salle (id de la salle) ou artiste (id de l'artiste) de la page. */
    #[Locked]
    public ?int $cible = null;

    public string $nom = '';

    public string $telephone = '';

    public string $email = '';

    public string $evenement = 'mariage';

    public string $date = '';

    public string $invites = '';

    public string $message = '';

    #[Locked]
    public bool $envoye = false;

    public function mount(string $sujet, ?int $cible = null): void
    {
        abort_unless(in_array($sujet, self::SUJETS, true), 404);
        $this->sujet = $sujet;
        $this->cible = $cible;
    }

    public function envoyer(SiteVitrine $site): void
    {
        foreach (['nom', 'telephone', 'email', 'message', 'invites'] as $champ) {
            $this->{$champ} = trim($this->{$champ});
        }
        $v = $this->validate($this->reglesCoordonnees() + [
            'evenement' => ['required', Rule::in(array_keys(trans('vitrine.devis.evenements', [], 'fr')))],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addYears(SiteVitrine::MAX_ANNEES)->toDateString()],
            'invites' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'message' => ['nullable', 'string', 'max:1500'],
        ], $this->messagesCoordonnees() + [
            'evenement.*' => __('vitrine.erreurs.evenement'), 'date.*' => __('vitrine.erreurs.date'),
            'invites.*' => __('vitrine.erreurs.invites'), 'message.*' => __('vitrine.erreurs.message'),
        ]);

        if (! $this->demandeAutorisee()) {
            $this->envoye = ! $this->getErrorBag()->has('telephone');

            return;
        }
        [$origine, $details, $services, $idSalle] = $this->contexte($site);
        $site->demanderDevis([
            'nom' => $v['nom'], 'telephone' => $v['telephone'], 'email' => $v['email'] ?: null, 'evenement' => $v['evenement'],
            'date' => $v['date'] ?: null, 'id_salle' => $idSalle, 'invites' => $v['invites'] !== '' ? (int) $v['invites'] : null,
            'services' => $services, 'message' => $v['message'], 'origine' => $origine, 'details' => $details,
        ], $this->langue);
        $this->envoye = true;
    }

    public function nouvelle(): void
    {
        $this->reset('nom', 'telephone', 'email', 'evenement', 'date', 'invites', 'message', 'envoye');
    }

    /** Ce que la page apporte à la demande : [origine, lignes de détails, services cochés, salle]. */
    private function contexte(SiteVitrine $site): array
    {
        return match ($this->sujet) {
            'salle' => ($s = $site->salles()->firstWhere('id_salle', $this->cible))
                ? ['Page de la salle '.$s->salle->nom, [], [], $s->id_salle]
                : ['Page d’une salle', [], [], null],
            'artiste' => ($a = Artiste::find($this->cible))
                ? ['Page de l’artiste '.$a->nom, ['Artiste souhaité : '.$a->nom], ['artistes'], null]
                : ['Page d’un artiste', [], ['artistes'], null],
            default => ['Page '.trans("vitrine.services.{$this->sujet}", [], 'fr'), [], [$this->sujet], null],
        };
    }

    public function render()
    {
        return view('livewire.vitrine.demande-devis');
    }
}
