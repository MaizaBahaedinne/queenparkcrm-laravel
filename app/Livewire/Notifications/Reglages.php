<?php

namespace App\Livewire\Notifications;

use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Activite\Push;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 🔔 Mes notifications : pour chaque type, le recevoir ou non, sur le téléphone ou non,
 * et pour l'activité de l'équipe : toute l'activité ou seulement celle de mon équipe (ma branche).
 * Aussi : les téléphones / ordinateurs qui reçoivent les notifications push.
 */
#[Title('Mes notifications')]
class Reglages extends Component
{
    public function mount(): void
    {
        abort_if($this->moi()->estPartenaire(), 403);
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    /** @return array<string, array{actif: bool, push: bool, portee: string}> */
    #[Computed]
    public function reglages(): array
    {
        $u = $this->moi();
        $lignes = DB::table('notifications_reglages')->where('id_utilisateur', $u->id)->get()->keyBy('type');

        return collect(Activite::typesPour($u))->mapWithKeys(fn ($t, $type) => [$type => Activite::reglage($u, $type, $lignes[$type] ?? null)])->all();
    }

    #[Computed]
    public function appareils()
    {
        return DB::table('push_abonnements')->where('id_utilisateur', Auth::id())->orderByDesc('cree_le')->get(['id', 'appareil', 'cree_le']);
    }

    /** Change un réglage : actif, push ou portee. */
    public function changer(string $type, string $champ, string|bool $valeur): void
    {
        $u = $this->moi();
        abort_unless(isset(Activite::typesPour($u)[$type]) && in_array($champ, ['actif', 'push', 'portee'], true), 403);
        $r = $this->reglages[$type];
        if ($champ === 'portee') {
            abort_unless(in_array($valeur, ['equipe', 'tous'], true) && Activite::TYPES[$type]['origine'] === 'equipe', 403);
            $r['portee'] = $valeur;
        } else {
            $r[$champ] = filter_var($valeur, FILTER_VALIDATE_BOOLEAN);
        }
        DB::table('notifications_reglages')->updateOrInsert(['id_utilisateur' => $u->id, 'type' => $type], $r);
        unset($this->reglages);
    }

    /** Même réglage pour tous les types. */
    public function tout(string $champ, bool $valeur): void
    {
        abort_unless(in_array($champ, ['actif', 'push'], true), 403);
        foreach (array_keys($this->reglages) as $type) {
            $this->changer($type, $champ, $valeur);
        }
    }

    /** Appelé par le navigateur après l'accord de l'utilisateur. */
    public function abonner(array $abonnement, ?string $appareil = null, bool $silencieux = false): void
    {
        if (! Push::abonner($this->moi()->id, $abonnement, $appareil)) {
            $silencieux || session()->now('erreur', "Ce téléphone n'a pas pu être enregistré.");

            return;
        }
        unset($this->appareils);
        $silencieux || session()->now('succes', 'Ce téléphone recevra vos notifications.');
    }

    public function oublier(int $id): void
    {
        DB::table('push_abonnements')->where('id', $id)->where('id_utilisateur', Auth::id())->delete();
        unset($this->appareils);
    }

    public function tester(Push $push): void
    {
        $n = $push->envoyerMaintenant([$this->moi()->id], [
            'titre' => 'Queen Park · essai', 'texte' => 'Les notifications arrivent bien sur cet appareil.',
            'lien' => route('notifications.reglages', [], false), 'tag' => 'essai',
        ]);
        unset($this->appareils);
        $erreurs = $push->erreurs();
        if ($n) {
            session()->now('succes', "Notification d'essai envoyée à {$n} appareil(s).".($erreurs ? ' Échec pour : '.implode(' | ', $erreurs) : ''));
        } else {
            session()->now('erreur', "Aucun appareil n'a reçu la notification d'essai.".($erreurs ? ' Raison : '.implode(' | ', $erreurs) : ' (aucun appareil enregistré)'));
        }
    }

    public function render()
    {
        $u = $this->moi();

        return view('livewire.notifications.reglages', [
            'types' => Activite::typesPour($u),
            'pushActif' => Push::actif(),
            'clePublique' => (string) config('queenpark.push.publique'),
        ])->layout($u->estServeur() ? 'layouts.serveur' : 'layouts.app');
    }
}
