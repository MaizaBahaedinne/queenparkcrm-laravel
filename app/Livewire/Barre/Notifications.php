<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Activite\Affichage;
use App\Services\Personnel\CentreNotifications;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * 🔔 Cloche de la barre du haut, deux onglets :
 *  - Activité : ce que fait l'équipe (réservations, modifications, paiements…), les messages et avis des clients ;
 *  - À faire : impayés à 30 jours, pré-réservations qui expirent, WhatsApp à envoyer.
 * Relue toutes les 30 secondes.
 */
class Notifications extends Component
{
    public const AFFICHEES = 15;

    public string $onglet = 'activite';

    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && (self::aFaireVisible($u) || Activite::typesPour($u) !== []);
    }

    public static function aFaireVisible(Utilisateur $u): bool
    {
        return ! $u->estServeur() && ! $u->estPartenaire() && $u->peutVoirUne(['salle', 'revenu', 'pre_reservation', 'whatsapp', 'crm']);
    }

    #[Computed]
    public function nonLues(): int
    {
        return DB::table('notifications_activite')->where('id_utilisateur', Auth::id())->whereNull('lu_le')->count();
    }

    /** Ouvre une notification : marquée lue, puis la page concernée. */
    public function ouvrir(int $id): void
    {
        $n = DB::table('notifications_activite')->where('id', $id)->where('id_utilisateur', Auth::id())->first();
        if (! $n) {
            return;
        }
        DB::table('notifications_activite')->where('id', $id)->whereNull('lu_le')->update(['lu_le' => now()]);
        unset($this->nonLues);
        if ($n->lien && str_starts_with($n->lien, '/')) {
            $this->redirect($n->lien, navigate: true);
        }
    }

    public function toutLu(): void
    {
        DB::table('notifications_activite')->where('id_utilisateur', Auth::id())->whereNull('lu_le')->update(['lu_le' => now()]);
        unset($this->nonLues);
    }

    public function render(CentreNotifications $centre)
    {
        /** @var Utilisateur $u */
        $u = Auth::user();
        $aFaire = self::aFaireVisible($u);
        $groupes = $aFaire ? $centre->pour($u) : [];
        if (! $aFaire) {
            $this->onglet = 'activite';
        }

        return view('livewire.barre.notifications', [
            'aFaire' => $aFaire,
            'groupes' => $groupes,
            'totalAFaire' => array_sum(array_column($groupes, 'total')),
            'activite' => Affichage::preparer(DB::table('notifications_activite')->where('id_utilisateur', $u->id)->orderByDesc('cree_le')->orderByDesc('id')->limit(self::AFFICHEES)->get()),
        ]);
    }
}
