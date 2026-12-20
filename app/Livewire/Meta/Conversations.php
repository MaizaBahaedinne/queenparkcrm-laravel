<?php

namespace App\Livewire\Meta;

use App\Models\MetaConversation;
use App\Models\MetaEvenement;
use App\Models\MetaMessage;
use App\Services\Meta\Graph;
use App\Services\Meta\Traitement;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 💬 Conversations Facebook / Instagram : ce que les clients écrivent, ce que l'IA répond.
 * L'équipe peut reprendre la main (l'IA se tait), répondre d'ici, ou rendre la conversation à l'IA.
 */
#[Title('Facebook & Instagram')]
class Conversations extends Component
{
    #[Url]
    public ?int $conversation = null;

    #[Url]
    public string $vue = 'messages';

    public string $reponse = '';

    public function choisir(int $id): void
    {
        $this->conversation = $id;
        $this->reset('reponse');
        unset($this->courante);
    }

    #[Computed]
    public function courante(): ?MetaConversation
    {
        return $this->conversation ? MetaConversation::with(['messages', 'prospect'])->find($this->conversation) : null;
    }

    public function reprendre(): void
    {
        $this->authorize('whatsapp');
        $this->courante?->update(['ia_active' => false, 'raison_equipe' => 'Reprise par '.(auth()->user()->nom ?: auth()->user()->email)]);
        unset($this->courante);
    }

    public function rendreALIa(): void
    {
        $this->authorize('whatsapp');
        $this->courante?->update(['ia_active' => true, 'pause_jusqu_a' => null, 'raison_equipe' => null]);
        unset($this->courante);
    }

    public function envoyer(Graph $graph): void
    {
        $this->authorize('whatsapp');
        $conv = $this->courante;
        $texte = trim($this->reponse);
        if (! $conv || $texte === '') {
            return;
        }
        $this->validate(['reponse' => ['required', 'string', 'max:'.(Graph::LONGUEUR[$conv->canal] ?? 1000)]], [], ['reponse' => 'réponse']);
        $r = $graph->envoyer($conv->canal, $conv->id_client, $texte);
        if (! $r['ok']) {
            $this->addError('reponse', $r['erreur']);

            return;
        }
        MetaMessage::create(['id_conversation' => $conv->id, 'auteur' => 'equipe', 'texte' => $texte, 'meta_id' => $r['data']['message_id'] ?? null]);
        $conv->update(['pause_jusqu_a' => now()->addHours(Traitement::PAUSE_EQUIPE), 'derniere_activite' => now()]);
        $this->reset('reponse');
        unset($this->courante);
    }

    public function render()
    {
        $conversations = MetaConversation::query()
            ->with(['messages' => fn ($q) => $q->reorder()->orderByDesc('created_at')->orderByDesc('id')->limit(1)])
            ->orderByDesc('derniere_activite')->limit(100)->get();
        $commentaires = $this->vue === 'commentaires'
            ? MetaEvenement::where('type', 'commentaire')->orderByDesc('created_at')->orderByDesc('id')->limit(200)->get() : collect();

        return view('livewire.meta.conversations', [
            'conversations' => $conversations, 'commentaires' => $commentaires,
            'actif' => (bool) Graph::reglages()['actif'],
        ]);
    }
}
