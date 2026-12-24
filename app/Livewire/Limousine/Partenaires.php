<?php

namespace App\Livewire\Limousine;

use App\Livewire\Limousine\Concerns\FormulaireApporteur;
use App\Models\PartenaireApporteur;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Partenaires apporteurs de la limousine (hôtels, agences, organisateurs…) : ils réservent pour leurs clients,
 * par l'équipe ou eux-mêmes depuis leur espace (demandes à accepter). Paiement suivi à chaque réservation.
 */
#[Title('Partenaires de la limousine')]
class Partenaires extends Component
{
    use FormulaireApporteur;

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless(! $u->estPartenaire() && $u->peutVoir('limousine'), 403);
    }

    #[Computed]
    public function partenaires()
    {
        $courses = DB::table('reservations')->where('type_service', 'limousine')
            ->where(fn ($q) => $q->whereNull('statut')->orWhere('statut', 'not like', 'annul%'))
            ->whereNotNull('id_apporteur')
            ->groupBy('id_apporteur')
            ->selectRaw('id_apporteur, COUNT(*) AS nb, SUM(GREATEST(prix_total - avance, 0)) AS reste, SUM(date_reservation >= CURDATE()) AS a_venir')
            ->get()->keyBy('id_apporteur');
        $attente = DB::table('demandes_limousine')->where('statut', 'en_attente')->groupBy('id_apporteur')
            ->selectRaw('id_apporteur, COUNT(*) AS nb')->pluck('nb', 'id_apporteur');

        return PartenaireApporteur::orderByDesc('actif')->orderBy('nom')->get()->map(function (PartenaireApporteur $p) use ($courses, $attente) {
            $c = $courses[$p->id] ?? null;
            $p->setAttribute('nb_courses', (int) ($c->nb ?? 0));
            $p->setAttribute('a_venir', (int) ($c->a_venir ?? 0));
            $p->setAttribute('reste_total', round((float) ($c->reste ?? 0), 3));
            $p->setAttribute('demandes_attente', (int) ($attente[$p->id] ?? 0));

            return $p;
        });
    }

    public function peutGerer(): bool
    {
        return $this->peutGererApporteurs();
    }

    protected function apresFormulaire(): void
    {
        unset($this->partenaires);
    }

    public function render()
    {
        return view('livewire.limousine.partenaires');
    }
}
