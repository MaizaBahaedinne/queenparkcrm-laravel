<?php

namespace App\Livewire\SiteVitrine;

use App\Models\VitrineFaq;
use Livewire\Component;

/**
 * 🌐 Site vitrine → FAQ : questions fréquentes en français, arabe et anglais (page /faq du site,
 * données FAQPage pour Google, llms.txt pour les moteurs IA). Une question à la fois s'édite.
 */
class Faq extends Component
{
    /** Questions que posent souvent les futurs mariés : elles préremplissent la question, la réponse reste à écrire. */
    public const SUGGESTIONS = [
        'Combien d\'invités peuvent accueillir vos salles ?',
        'Quels sont vos tarifs ?',
        'Comment réserver une date ?',
        'Quelle avance faut-il verser pour réserver ?',
        'Quels services proposez-vous en plus de la salle ?',
        'Y a-t-il un parking pour les invités ?',
        'Peut-on choisir son traiteur ?',
        'Jusqu\'à quelle heure dure la soirée ?',
        'Où se trouve Queen Park et comment y accéder ?',
        'Peut-on visiter les salles avant de réserver ?',
    ];

    /** Question ouverte : son id, 0 = nouvelle, null = aucune. */
    public ?int $edition = null;

    public array $form = [];

    public function mount(): void
    {
        $this->authorize('vitrine');
    }

    public function nouvelle(?string $suggestion = null): void
    {
        $this->resetValidation();
        $this->edition = 0;
        $this->form = ['question_fr' => in_array($suggestion, self::SUGGESTIONS, true) ? $suggestion : '', 'reponse_fr' => '',
            'question_ar' => '', 'reponse_ar' => '', 'question_en' => '', 'reponse_en' => '', 'visible' => true];
    }

    public function modifier(int $id): void
    {
        $this->resetValidation();
        $f = VitrineFaq::findOrFail($id);
        $this->edition = $f->id;
        $this->form = collect($f->only(['question_fr', 'reponse_fr', 'question_ar', 'reponse_ar', 'question_en', 'reponse_en']))
            ->map(fn ($v) => (string) $v)->all() + ['visible' => $f->visible];
    }

    public function fermer(): void
    {
        $this->reset('edition', 'form');
        $this->resetValidation();
    }

    public function enregistrer(): void
    {
        $this->authorize('vitrine');
        abort_if($this->edition === null, 404);
        $regles = ['form.visible' => ['boolean'], 'form.question_fr' => ['required', 'string', 'max:255'], 'form.reponse_fr' => ['required', 'string', 'max:3000']];
        foreach (['ar', 'en'] as $l) {
            $regles["form.question_$l"] = ['nullable', 'string', 'max:255'];
            $regles["form.reponse_$l"] = ['nullable', 'string', 'max:3000'];
        }
        $v = $this->validate($regles, [], ['form.question_fr' => 'question en français', 'form.reponse_fr' => 'réponse en français', 'form.*' => 'texte'])['form'];
        $v = array_map(fn ($x) => is_string($x) ? (trim($x) === '' ? null : trim($x)) : $x, $v);

        if ($this->edition === 0) {
            VitrineFaq::create($v + ['ordre' => (int) VitrineFaq::max('ordre') + 1]);
            session()->flash('succes', 'Question ajoutée.');
        } else {
            VitrineFaq::findOrFail($this->edition)->update($v);
            session()->flash('succes', 'Question enregistrée.');
        }
        $this->fermer();
    }

    public function basculer(int $id): void
    {
        $this->authorize('vitrine');
        $f = VitrineFaq::findOrFail($id);
        $f->update(['visible' => ! $f->visible]);
    }

    public function supprimer(int $id): void
    {
        $this->authorize('vitrine');
        VitrineFaq::findOrFail($id)->delete();
        if ($this->edition === $id) {
            $this->fermer();
        }
        session()->flash('succes', 'Question supprimée.');
    }

    /** Monte (-1) ou descend (+1) une question : l'ordre est renuméroté de 1 à n. */
    public function deplacer(int $id, int $sens): void
    {
        $this->authorize('vitrine');
        $liste = VitrineFaq::orderBy('ordre')->orderBy('id')->pluck('id')->all();
        $i = array_search($id, $liste, true);
        $j = $i === false ? false : $i + ($sens < 0 ? -1 : 1);
        if ($j === false || ! isset($liste[$j])) {
            return;
        }
        [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
        foreach ($liste as $rang => $faqId) {
            VitrineFaq::whereKey($faqId)->update(['ordre' => $rang + 1]);
        }
    }

    public function render()
    {
        $questions = VitrineFaq::orderBy('ordre')->orderBy('id')->get();

        return view('livewire.site-vitrine.faq', [
            'questions' => $questions,
            'suggestions' => array_values(array_diff(self::SUGGESTIONS, $questions->pluck('question_fr')->all())),
        ]);
    }
}
