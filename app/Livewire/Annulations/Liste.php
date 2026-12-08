<?php

namespace App\Livewire\Annulations;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Contrats et services annulés (ancien annulations.php), hors pré-réservations
 * (elles ont leur propre liste). Filtre par type de service, recherche, feuille à signer.
 */
class Liste extends Component
{
    use WithPagination;

    public const TYPES = ['tous', 'salle', 'limousine', 'troupe', 'prestation', 'photographe'];

    #[Url(except: 'tous')]
    public string $type = 'tous';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->peutVoir('annulation'), 403);
        if (! in_array($this->type, self::TYPES, true)) {
            $this->type = 'tous';
        }
    }

    public function filtrer(string $type): void
    {
        $this->type = in_array($type, self::TYPES, true) ? $type : 'tous';
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    private function base(): Builder
    {
        return Reservation::query()->where('statut', 'like', 'annul%')->contrats();
    }

    /** @return array<string, int> */
    #[Computed]
    public function chiffres(): array
    {
        $parType = $this->base()->selectRaw('type_service, COUNT(*) AS n')->groupBy('type_service')->pluck('n', 'type_service');

        return ['tous' => (int) $parType->sum()] + collect(self::TYPES)->except(0)->mapWithKeys(fn ($t) => [$t => (int) ($parType[$t] ?? 0)])->all();
    }

    #[Computed]
    public function annulations()
    {
        $q = $this->base()->with(['salle', 'contratSalle'])
            ->when($this->type !== 'tous', fn ($q) => $q->where('type_service', $this->type));

        $texte = trim($this->recherche);
        if ($texte !== '') {
            // 12-12-2026 ou 12.12.2026 → 12/12/2026
            if (preg_match('/^\d{1,2}[-.]\d/', $texte)) {
                $texte = preg_replace('/(\d)[-.](?=\d)/', '$1/', $texte);
            }
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texte).'%';
            $q->where(fn (Builder $q) => $q
                ->where('nom_client', 'like', $like)
                ->orWhere('prenom_client', 'like', $like)
                ->orWhere('noms_maries', 'like', $like)
                ->orWhere('cin', 'like', $like)
                ->orWhere('telephone', 'like', $like)
                ->orWhere('motif_annulation', 'like', $like)
                ->orWhere('annule_par', 'like', $like)
                ->orWhereRaw("DATE_FORMAT(date_reservation, '%d/%m/%Y') LIKE ?", [$like])
                ->orWhere('numero', ctype_digit($texte) ? (int) $texte : -1));
        }

        return $q->orderByDesc('date_reservation')->orderByDesc('id')->paginate(20);
    }

    /** Lien « Voir » : la fiche du contrat de salle (la sienne ou celle de sa salle), sinon l'ancienne page du service. */
    public function lienFiche(Reservation $r): array
    {
        if ($r->type_service === 'salle') {
            return [route('contrats.fiche', $r), false];
        }
        if ($r->type_service === 'limousine') {
            return [route('limousine.fiche', $r), false];
        }

        return [route('services.fiche', $r), false];
    }

    public function render()
    {
        return view('livewire.annulations.liste')->title('Annulations');
    }
}
