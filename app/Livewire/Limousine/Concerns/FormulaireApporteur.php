<?php

namespace App\Livewire\Limousine\Concerns;

use App\Models\PartenaireApporteur;
use App\Models\Utilisateur;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Fenêtre « Nouveau partenaire / Modifier le partenaire » (hôtel, agence, organisateur…).
 * Le téléphone sert à la connexion à son espace : un seul partenaire par numéro.
 */
trait FormulaireApporteur
{
    /** @var array{nom: string, type: string, contact: string, telephone: string, email: string, notes: string, actif: bool} */
    public array $formulaire = [];

    public ?int $formulaireId = null;

    public bool $formulaireOuvert = false;

    protected function peutGererApporteurs(): bool
    {
        $u = Auth::user();

        return $u instanceof Utilisateur && ! $u->estPartenaire() && $u->peutVoir('limousine') && $u->can('gerer');
    }

    public function ouvrirFormulaire(?int $id = null): void
    {
        abort_unless($this->peutGererApporteurs(), 403);
        $p = $id ? PartenaireApporteur::findOrFail($id) : null;
        $this->formulaireId = $p?->id;
        $this->formulaire = [
            'nom' => (string) $p?->nom, 'type' => (string) $p?->type, 'contact' => (string) $p?->contact,
            'telephone' => (string) $p?->telephone, 'email' => (string) $p?->email, 'notes' => (string) $p?->notes,
            'actif' => $p ? (bool) $p->actif : true,
        ];
        $this->resetErrorBag();
        $this->formulaireOuvert = true;
    }

    public function fermerFormulaire(): void
    {
        $this->formulaireOuvert = false;
        $this->resetErrorBag();
    }

    public function enregistrerFormulaire()
    {
        abort_unless($this->peutGererApporteurs(), 403);
        $this->formulaire['telephone'] = ContratsClient::normaliser((string) ($this->formulaire['telephone'] ?? '')) ?? (string) ($this->formulaire['telephone'] ?? '');
        $d = $this->validate([
            'formulaire.nom' => ['required', 'string', 'max:150'],
            'formulaire.type' => ['nullable', Rule::in(array_keys(PartenaireApporteur::TYPES))],
            'formulaire.contact' => ['nullable', 'string', 'max:150'],
            'formulaire.telephone' => ['required', 'regex:/^[2-9]\d{7}$/', Rule::unique('partenaires_apporteurs', 'telephone')->ignore($this->formulaireId)],
            'formulaire.email' => ['nullable', 'email', 'max:150'],
            'formulaire.notes' => ['nullable', 'string', 'max:1000'],
            'formulaire.actif' => ['boolean'],
        ], [
            'formulaire.telephone.regex' => 'Numéro tunisien à 8 chiffres (ex. 22 123 456).',
            'formulaire.telephone.unique' => 'Ce numéro est déjà celui d\'un autre partenaire.',
        ], ['formulaire.nom' => 'nom', 'formulaire.telephone' => 'téléphone', 'formulaire.email' => 'e-mail'])['formulaire'];
        $d = collect($d)->map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v)->all();

        if ($this->formulaireId) {
            PartenaireApporteur::findOrFail($this->formulaireId)->update($d);
            $this->formulaireOuvert = false;
            $this->apresFormulaire();
            session()->flash('succes', 'Partenaire enregistré.');

            return null;
        }

        $p = PartenaireApporteur::create($d + ['ajoute_par' => Auth::user()->nom]);
        session()->flash('succes', 'Partenaire ajouté : donnez-lui son code d\'accès (ci-dessous) pour qu\'il puisse envoyer ses demandes.');

        return $this->redirectRoute('limousine.partenaire', $p, navigate: true);
    }

    /** Après une modification : vider les données calculées. */
    protected function apresFormulaire(): void {}
}
