<?php

namespace App\Livewire\Vitrine;

use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 🌐 Demande de devis : devient un prospect « nouveau » dans le CRM (source « Site web »), à rappeler le jour même.
 * Anti-abus : champ piège invisible (les robots le remplissent) et 5 demandes par heure et par adresse IP.
 */
#[Layout('layouts.vitrine')]
class Devis extends Component
{
    use AvecLangue;

    public const SERVICES = ['troupe', 'artistes', 'photographe', 'limousine'];

    public string $nom = '';

    public string $telephone = '';

    public string $email = '';

    public string $evenement = 'mariage';

    public string $date = '';

    public string $salle = '';

    public string $invites = '';

    /** @var list<string> */
    public array $services = [];

    public string $message = '';

    /** Champ piège : invisible pour les personnes, rempli par les robots */
    public string $site_web = '';

    #[Locked]
    public bool $envoye = false;

    public function mount(): void
    {
        $date = (string) request()->query('date', '');
        $this->date = SiteVitrine::controlerDate($date) === 'ok' ? $date : '';
        $this->salle = ctype_digit((string) request()->query('salle', '')) ? (string) request()->query('salle') : '';
    }

    public function envoyer(SiteVitrine $site): void
    {
        foreach (['nom', 'telephone', 'email', 'message', 'invites'] as $champ) {
            $this->{$champ} = trim($this->{$champ});
        }
        $salles = $site->salles()->pluck('id_salle')->all();
        $v = $this->validate([
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['required', 'string', 'max:40', 'regex:/^\+?[\d\s.\-]{8,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'evenement' => ['required', Rule::in(array_keys(trans('vitrine.devis.evenements', [], 'fr')))],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addYears(SiteVitrine::MAX_ANNEES)->toDateString()],
            'salle' => ['nullable', Rule::in(array_map('strval', $salles))],
            'invites' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'services' => ['array'], 'services.*' => [Rule::in(self::SERVICES)],
            'message' => ['nullable', 'string', 'max:1500'],
        ], [
            'nom.*' => __('vitrine.erreurs.nom'), 'telephone.*' => __('vitrine.erreurs.telephone'), 'email.*' => __('vitrine.erreurs.email'),
            'evenement.*' => __('vitrine.erreurs.evenement'), 'date.*' => __('vitrine.erreurs.date'), 'salle.*' => __('vitrine.erreurs.evenement'),
            'invites.*' => __('vitrine.erreurs.invites'), 'services.*' => __('vitrine.erreurs.evenement'), 'message.*' => __('vitrine.erreurs.message'),
        ]);

        if ($this->site_web !== '') {
            $this->envoye = true; // robot : on fait comme si, sans rien enregistrer

            return;
        }
        $cle = 'vitrine-devis:'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, (int) config('queenpark.vitrine.demandes_par_heure'))) {
            $this->addError('telephone', __('vitrine.devis.trop'));

            return;
        }
        RateLimiter::hit($cle, 3600);

        $site->demanderDevis([
            'nom' => $v['nom'], 'telephone' => $v['telephone'], 'email' => $v['email'] ?: null, 'evenement' => $v['evenement'],
            'date' => $v['date'] ?: null, 'id_salle' => $v['salle'] !== '' ? (int) $v['salle'] : null,
            'invites' => $v['invites'] !== '' ? (int) $v['invites'] : null, 'services' => array_values(array_unique($v['services'])), 'message' => $v['message'],
        ], $this->langue);
        $this->envoye = true;
    }

    public function nouvelle(): void
    {
        $this->reset('nom', 'telephone', 'email', 'evenement', 'date', 'salle', 'invites', 'services', 'message', 'envoye');
    }

    public function render(SiteVitrine $site)
    {
        return view('livewire.vitrine.devis', ['salles' => $site->salles()])->title(__('vitrine.devis.titre'));
    }
}
