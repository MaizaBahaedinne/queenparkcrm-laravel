<?php

namespace App\Livewire\Sms;

use App\Services\WhatsApp\Diffusion;
use App\Services\WhatsApp\Sms;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * 📣 SMS groupé : choisir les clients (contrats de salle par année de fête), écrire le message (arabe ou français),
 * voir l'aperçu et le nombre de SMS, puis envoyer. Rien ne part avant la confirmation.
 */
class MessageGroupe extends Component
{
    /** @var list<string> */
    public array $annees = [];

    public bool $avecPre = false;

    public string $message = '';

    public function mount(): void
    {
        $this->authorize('whatsapp');
    }

    #[Computed]
    public function anneesDisponibles(): array
    {
        return Diffusion::annees($this->avecPre);
    }

    #[Computed]
    public function destinataires()
    {
        return Diffusion::destinataires($this->annees, $this->avecPre);
    }

    /** Nombre de SMS par client (le plus long des messages remplis), total, alphabet. */
    #[Computed]
    public function calcul(): array
    {
        $d = $this->destinataires;
        $exemple = $d->first(fn ($r, $tel) => ! str_starts_with($tel, 'sans:'));
        $textes = trim($this->message) === '' ? collect() : $d->map(fn ($r) => Diffusion::texte($this->message, $r));
        $parts = $textes->map(fn ($t) => Sms::parts($t))->max() ?? 0;
        $valides = $d->keys()->reject(fn ($k) => str_starts_with($k, 'sans:'))->count();
        $apercu = $exemple && trim($this->message) !== '' ? Diffusion::texte($this->message, $exemple) : '';

        return [
            'valides' => $valides,
            'manquants' => $d->count() - $valides,
            'parts' => $parts,
            'total' => $textes->filter(fn ($t, $tel) => ! str_starts_with($tel, 'sans:'))->sum(fn ($t) => Sms::parts($t)),
            'unicode' => $apercu !== '' && ! Sms::gsm($apercu),
            'caracteres' => mb_strlen($apercu),
            'apercu' => $apercu,
        ];
    }

    public function updated(string $champ): void
    {
        unset($this->destinataires, $this->calcul, $this->anneesDisponibles);
        if ($champ === 'avecPre') {
            $this->annees = array_values(array_intersect($this->annees, array_map('strval', array_keys($this->anneesDisponibles))));
        }
    }

    public function envoyer(Diffusion $diffusion): void
    {
        $this->authorize('whatsapp');
        $this->validate([
            'message' => ['required', 'string', 'min:5', 'max:1000'],
            'annees' => ['required', 'array', 'min:1'],
            'annees.*' => ['integer', 'between:2000,2100'],
        ], ['annees.required' => 'Choisissez au moins une année.'], ['message' => 'message']);
        if ($this->calcul['valides'] === 0) {
            $this->addError('annees', 'Aucun client avec un numéro valide pour ces années.');

            return;
        }
        [, $enFile, $manquants] = $diffusion->envoyer(trim($this->message), array_map('intval', $this->annees), $this->avecPre, Auth::user()->nom ?: Auth::user()->email);
        $this->reset('message', 'annees', 'avecPre');
        unset($this->destinataires, $this->calcul);
        $allume = Sms::config() !== null;
        session()->flash('succes', "$enFile SMS mis dans « À envoyer »".($manquants ? " ($manquants client(s) sans numéro valide : onglet « Numéros manquants »)" : '').'. '
            .($allume ? 'Le canal SMS est allumé : ils partent tout seuls dans les prochaines minutes.' : 'Le canal SMS est éteint : envoyez-les depuis l\'onglet « À envoyer ».'));
        $this->redirectRoute('sms', ['onglet' => 'attente'], navigate: true);
    }

    public function render()
    {
        return view('livewire.sms.message-groupe', [
            'historique' => Diffusion::historique(),
            'allume' => Sms::config() !== null,
            'pret' => Sms::pret(Sms::reglages()),
        ]);
    }
}
