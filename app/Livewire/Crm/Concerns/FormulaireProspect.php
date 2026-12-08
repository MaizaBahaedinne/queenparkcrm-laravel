<?php

namespace App\Livewire\Crm\Concerns;

use App\Models\Prospect;
use App\Models\Utilisateur;
use App\Services\Crm\ProspectsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Formulaire « Nouveau prospect / Modifier » (fenêtre), commun à la liste et à la fiche. */
trait FormulaireProspect
{
    public bool $formulaireOuvert = false;

    /** @var array<string, mixed> */
    public array $f = [];

    protected function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    protected function remplirFormulaire(?Prospect $p): void
    {
        $this->resetErrorBag();
        $this->f = [
            'nom' => $p->nom ?? '', 'prenom' => $p->prenom ?? '', 'telephone' => $p->telephone ?? '', 'telephone2' => $p->telephone2 ?? '',
            'email' => $p->email ?? '',
            'source' => $p->source ?? '', 'wilaya' => $p->wilaya ?? '', 'type_evenement' => $p->type_evenement ?? '',
            'date_souhaitee' => $p?->date_souhaitee?->toDateString() ?? '', 'id_salle' => (string) ($p->id_salle ?? ''),
            'nombre_invites' => (string) ($p->nombre_invites ?? ''), 'budget' => $p?->budget !== null ? (string) (float) $p->budget : '',
            'notes' => $p->notes ?? '',
            'date_relance' => $p?->date_relance?->toDateString() ?? ($p ? '' : today()->addDays((int) config('queenpark.crm.jours_relance'))->toDateString()),
        ];
        $this->formulaireOuvert = true;
    }

    protected function enregistrerFormulaire(?Prospect $p): Prospect
    {
        $this->authorize('crm');
        foreach ($this->f as $cle => $valeur) {
            $this->f[$cle] = is_string($valeur) ? trim($valeur) : $valeur;
        }
        $this->f['budget'] = str_replace([' ', ','], ['', '.'], (string) ($this->f['budget'] ?? ''));
        $v = $this->validate([
            'f.nom' => ['required', 'string', 'max:100'],
            'f.prenom' => ['nullable', 'string', 'max:100'],
            'f.telephone' => ['required', 'string', 'max:40', 'regex:/^\+?[\d\s.\-]{8,}$/'],
            'f.telephone2' => ['nullable', 'string', 'max:40', 'regex:/^\+?[\d\s.\-]{8,}$/'],
            'f.email' => ['nullable', 'email', 'max:150'],
            'f.source' => ['nullable', 'string', 'max:100'],
            'f.wilaya' => ['nullable', Rule::in(config('queenpark.wilayas'))],
            'f.type_evenement' => ['nullable', 'string', 'max:50'],
            'f.date_souhaitee' => ['nullable', 'date_format:Y-m-d'],
            'f.id_salle' => ['nullable', 'integer', 'exists:salles,id'],
            'f.nombre_invites' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'f.budget' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'f.notes' => ['nullable', 'string', 'max:2000'],
            'f.date_relance' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'f.telephone.regex' => 'Numéro invalide (au moins 8 chiffres).',
            'f.telephone2.regex' => 'Numéro invalide (au moins 8 chiffres).',
        ], [
            'f.nom' => 'nom', 'f.telephone' => 'téléphone', 'f.telephone2' => 'téléphone 2', 'f.email' => 'e-mail', 'f.date_souhaitee' => 'date souhaitée',
            'f.nombre_invites' => "nombre d'invités", 'f.budget' => 'budget', 'f.date_relance' => 'date de relance', 'f.id_salle' => 'salle',
        ])['f'];
        $donnees = array_map(fn ($x) => $x === '' ? null : $x, $v);
        $donnees['email'] = $donnees['email'] ? mb_strtolower($donnees['email']) : null;

        $prospect = app(ProspectsService::class)->enregistrer($donnees, $p, $this->utilisateur());
        $this->formulaireOuvert = false;

        return $prospect;
    }

    public function fermerFormulaire(): void
    {
        $this->formulaireOuvert = false;
        $this->resetErrorBag();
    }
}
