<?php

namespace App\Livewire\Revenus;

use App\Models\Paiement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Historique des revenus (ancien revenus.php) : tous les paiements encaissés, du plus récent au plus ancien,
 * par service, avec recherche (client, salle, reçu par, date…), période et total de ce qui est affiché.
 * « Avance » = premier paiement de la réservation, « Partie » = les suivants.
 */
#[Title('Revenus')]
class Liste extends Component
{
    use WithPagination;

    /** filtre => [libellé, condition sur paiements.type_service] */
    public const FILTRES = [
        'tous' => ['Tous', null],
        'salle' => ['Salles', 'Salle'],
        'limousine' => ['Limousine', 'Limousine'],
        'troupe' => ['Troupe', 'Troupe Musicale'],
        'prestation' => ['Prestation', 'Prestation%'],
        'photographe' => ['Photographe', 'Photographe'],
    ];

    #[Url(as: 'filtre', except: 'tous')]
    public string $filtre = 'tous';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    #[Url(except: '')]
    public string $du = '';

    #[Url(except: '')]
    public string $au = '';

    public function mount(): void
    {
        $this->authorize('revenu');
        $this->filtre = isset(self::FILTRES[$this->filtre]) ? $this->filtre : 'tous';
        $this->du = $this->dateValide($this->du);
        $this->au = $this->dateValide($this->au);
    }

    private function dateValide(string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : '';
    }

    public function filtrer(string $filtre): void
    {
        $this->filtre = isset(self::FILTRES[$filtre]) ? $filtre : 'tous';
        $this->resetPage();
    }

    public function updated(string $propriete): void
    {
        if (in_array($propriete, ['du', 'au'], true)) {
            $this->{$propriete} = $this->dateValide($this->{$propriete});
        }
        $this->resetPage();
    }

    public function effacer(): void
    {
        $this->reset('recherche', 'du', 'au');
        $this->resetPage();
    }

    private function requete(): Builder
    {
        $condition = self::FILTRES[$this->filtre][1];
        $q = Paiement::query()->from('paiements as p')
            ->join('reservations as r', 'r.id', '=', 'p.id_reservation')
            ->leftJoin('salles as s', 's.id', '=', 'r.service_id')
            ->when($condition, fn ($q) => str_contains($condition, '%') ? $q->where('p.type_service', 'like', $condition) : $q->where('p.type_service', $condition))
            ->when($this->du, fn ($q) => $q->where('p.date_paiement', '>=', $this->du.' 00:00:00'))
            ->when($this->au, fn ($q) => $q->where('p.date_paiement', '<=', $this->au.' 23:59:59'));

        // Chaque mot doit se trouver quelque part : « haythem avance », « soltana 12/2026 »…
        foreach (preg_split('/\s+/', trim($this->recherche), -1, PREG_SPLIT_NO_EMPTY) as $mot) {
            $motDate = preg_match('/^\d{1,2}[-.]\d/', $mot) ? preg_replace('/(\d)[-.](?=\d)/', '$1/', $mot) : $mot;
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $motDate).'%';
            $motCle = mb_strtolower($mot);
            $q->where(function (Builder $q) use ($like, $motCle) {
                $q->where('r.nom_client', 'like', $like)->orWhere('r.prenom_client', 'like', $like)->orWhere('r.noms_maries', 'like', $like)
                    ->orWhere('s.nom', 'like', $like)->orWhere('p.recu_par', 'like', $like)->orWhere('p.type_service', 'like', $like)
                    ->orWhereRaw("DATE_FORMAT(p.date_paiement, '%d/%m/%Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(r.date_reservation, '%d/%m/%Y') LIKE ?", [$like])
                    ->orWhereRaw('CAST(p.montant AS CHAR) LIKE ?', [$like]);
                if (str_starts_with('avance', $motCle) && strlen($motCle) >= 3) {
                    $q->orWhereRaw('p.id = (SELECT MIN(p2.id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation)');
                } elseif (str_starts_with('partie', $motCle) && strlen($motCle) >= 3) {
                    $q->orWhereRaw('p.id <> (SELECT MIN(p2.id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation)');
                }
            });
        }

        return $q;
    }

    #[Computed]
    public function resume(): array
    {
        $r = $this->requete()->toBase()->selectRaw('COUNT(*) AS nb, COALESCE(SUM(p.montant), 0) AS total')->first();

        return ['nb' => (int) $r->nb, 'total' => (float) $r->total];
    }

    #[Computed]
    public function paiements()
    {
        return $this->requete()
            ->select(['p.id', 'p.id_reservation', 'p.date_paiement', 'p.montant', 'p.recu_par', 'p.type_service',
                'r.date_reservation', 'r.nom_client', 'r.prenom_client', 'r.noms_maries', 'r.type_service as service', 'r.type_contrat', 's.nom as nom_salle'])
            ->addSelect(DB::raw('(p.id = (SELECT MIN(p2.id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation)) AS est_avance'))
            ->orderByDesc('p.date_paiement')->orderByDesc('p.id')
            ->paginate(20);
    }

    /** Lien « Voir » vers la fiche de la réservation payée. */
    public static function lien(Paiement $p): string
    {
        return match ($p->service) {
            'salle' => route('contrats.fiche', $p->id_reservation),
            'limousine' => route('limousine.fiche', $p->id_reservation),
            default => route('services.fiche', $p->id_reservation),
        };
    }

    public function render()
    {
        return view('livewire.revenus.liste');
    }
}
