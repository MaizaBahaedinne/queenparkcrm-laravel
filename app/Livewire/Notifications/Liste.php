<?php

namespace App\Livewire\Notifications;

use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Activite\Affichage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 🔔 Toutes mes notifications : par jour, filtrées (non lues, réservations, paiements, clients…).
 */
#[Title('Notifications')]
class Liste extends Component
{
    public const PAR_PAGE = 30;

    #[Url(as: 'non-lues', except: false)]
    public bool $nonLues = false;

    #[Url(except: '')]
    public string $groupe = '';

    public int $nombre = self::PAR_PAGE;

    public function updated(string $champ): void
    {
        if (in_array($champ, ['nonLues', 'groupe'], true)) {
            $this->nombre = self::PAR_PAGE;
        }
    }

    public function plus(): void
    {
        $this->nombre += self::PAR_PAGE;
    }

    public function ouvrir(int $id): void
    {
        $n = DB::table('notifications_activite')->where('id', $id)->where('id_utilisateur', Auth::id())->first();
        if (! $n) {
            return;
        }
        DB::table('notifications_activite')->where('id', $id)->whereNull('lu_le')->update(['lu_le' => now()]);
        if ($n->lien && str_starts_with($n->lien, '/')) {
            $this->redirect($n->lien, navigate: true);
        }
    }

    public function toutLu(): void
    {
        DB::table('notifications_activite')->where('id_utilisateur', Auth::id())->whereNull('lu_le')->update(['lu_le' => now()]);
    }

    /** Groupes de types (Réservations, Paiements, Clients…) que ce compte reçoit. */
    private function groupes(Utilisateur $u): array
    {
        return collect(Activite::typesPour($u))->groupBy('groupe', true)->map(fn ($t) => $t->keys()->all())->all();
    }

    public function render()
    {
        /** @var Utilisateur $u */
        $u = Auth::user();
        $groupes = $this->groupes($u);
        $types = $groupes[$this->groupe] ?? null;
        $requete = DB::table('notifications_activite')->where('id_utilisateur', $u->id)
            ->when($this->nonLues, fn ($q) => $q->whereNull('lu_le'))
            ->when($types !== null, fn ($q) => $q->whereIn('type', $types));
        $lignes = (clone $requete)->orderByDesc('cree_le')->orderByDesc('id')->limit($this->nombre + 1)->get();
        $encore = $lignes->count() > $this->nombre;

        $parJour = Affichage::preparer($lignes->take($this->nombre))->groupBy(function (array $n) {
            $jour = $n['quand']->copy()->startOfDay();

            return match (true) {
                $jour->isToday() => "Aujourd'hui",
                $jour->isYesterday() => 'Hier',
                default => ucfirst($jour->locale('fr')->translatedFormat($jour->year === now()->year ? 'l j F' : 'l j F Y')),
            };
        });

        return view('livewire.notifications.liste', [
            'parJour' => $parJour,
            'encore' => $encore,
            'groupes' => array_keys($groupes),
            'totalNonLues' => DB::table('notifications_activite')->where('id_utilisateur', $u->id)->whereNull('lu_le')->count(),
        ])->layout(match (true) {
            $u->estPartenaire() => 'layouts.partenaire',
            $u->estServeur() => 'layouts.serveur',
            default => 'layouts.app',
        });
    }
}
