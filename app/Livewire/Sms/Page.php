<?php

namespace App\Livewire\Sms;

use App\Exceptions\RegleMetier;
use App\Livewire\WhatsApp\Page as PageWhatsApp;
use App\Services\WhatsApp\FileMessages;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Sms;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Messages téléphone (ancien sms.php) : les mêmes messages que WhatsApp, envoyés par le pack SMS.
 * Onglets : à envoyer · numéros manquants · historique. Même accès que les messages WhatsApp.
 */
#[Title('SMS')]
class Page extends Component
{
    use WithPagination;

    public const ONGLETS = [
        'attente' => ['À envoyer', 'bi-send'],
        'invalides' => ['Numéros manquants', 'bi-exclamation-triangle'],
        'historique' => ['Historique', 'bi-clock-history'],
        'groupe' => ['Message groupé', 'bi-megaphone'],
    ];

    #[Url(except: 'attente')]
    public string $onglet = 'attente';

    public function mount(Notifications $notifications): void
    {
        $this->authorize('whatsapp');
        $this->onglet = isset(self::ONGLETS[$this->onglet]) ? $this->onglet : 'attente';
        $notifications->synchroniserSansErreur(30);
    }

    private function moi(): string
    {
        return Auth::user()->nom ?: Auth::user()->email;
    }

    public function choisirOnglet(string $onglet): void
    {
        $this->onglet = isset(self::ONGLETS[$onglet]) ? $onglet : 'attente';
        $this->resetPage();
    }

    public function envoyer(int $id, Sms $sms): void
    {
        $this->authorize('whatsapp');
        try {
            session()->now('succes', $sms->envoyerParId($id, $this->moi()));
        } catch (RegleMetier $e) {
            session()->now('erreur', $e->getMessage());
        }
        unset($this->compteurs);
    }

    /** « Envoyer tout » : un lot à la fois, la page rappelle tant qu'il en reste (comme avant). */
    public function envoyerLot(Sms $sms): array
    {
        $this->authorize('whatsapp');
        unset($this->compteurs);

        return $sms->envoyerEnAttente(15);
    }

    public function ignorer(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('sms_messages')->where('id', $id)->where('statut', '<>', 'envoye')
            ->update(['statut' => 'ignore', 'envoye_par' => mb_substr($this->moi(), 0, 100), 'date_envoi' => now()]);
        FileMessages::masquerMotDePasse();
        unset($this->compteurs);
    }

    public function remettre(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('sms_messages')->where('id', $id)
            ->update(['statut' => DB::raw("IF(telephone IS NULL, 'numero_invalide', 'en_attente')"), 'tentatives' => 0, 'erreur' => null]);
        unset($this->compteurs);
        session()->now('succes', 'Le SMS est remis dans « À envoyer ».');
    }

    public function verifier(Notifications $notifications): void
    {
        $this->authorize('whatsapp');
        $n = max(0, $notifications->synchroniser());
        unset($this->compteurs);
        session()->now('succes', 'Vérification terminée : '.$n.' nouveau'.($n > 1 ? 'x' : '').' message'.($n > 1 ? 's' : '').'.');
    }

    #[Computed]
    public function compteurs(): array
    {
        $s = DB::table('sms_messages')->groupBy('statut')->selectRaw('statut, COUNT(*) AS n')->pluck('n', 'statut');

        return [
            'attente' => (int) ($s['en_attente'] ?? 0) + (int) ($s['erreur'] ?? 0),
            'invalides' => (int) ($s['numero_invalide'] ?? 0),
            'mois' => DB::table('sms_messages')->where('statut', 'envoye')->where('date_envoi', '>=', now()->startOfMonth())->count(),
        ];
    }

    public static function destination(string $type, ?string $source): array
    {
        return match (Sms::categorie($type, $source)) {
            'client' => ['Client', 'bg-sky-100 text-sky-800', 'bi-person-heart'],
            'admin' => ['Administration', 'bg-violet-100 text-violet-800', 'bi-person-badge'],
            'fete' => ['Vœux', 'bg-cyan-100 text-cyan-800', 'bi-stars'],
            default => ['Prestataire', 'bg-amber-100 text-amber-800', 'bi-briefcase'],
        };
    }

    public function render()
    {
        $reglages = Sms::reglages();
        $q = DB::table('sms_messages as s')->leftJoin('reservations as r', 'r.id', '=', 's.id_reservation')
            ->select('s.*', 'r.numero', 'r.type_service')->orderByDesc('s.id');
        match ($this->onglet) {
            'attente' => $q->whereIn('s.statut', ['en_attente', 'erreur']),
            'invalides' => $q->where('s.statut', 'numero_invalide'),
            'historique' => $q->whereIn('s.statut', ['envoye', 'ignore']),
            'groupe' => $q->whereRaw('1 = 0'), // onglet à part : MessageGroupe
        };

        return view('livewire.sms.page', [
            'messages' => $q->paginate(30),
            'pret' => Sms::pret($reglages),
            'allume' => Sms::config() !== null,
            'expediteur' => $reglages['expediteur'],
            'libelleType' => fn (string $t) => PageWhatsApp::libelleType($t),
        ]);
    }
}
