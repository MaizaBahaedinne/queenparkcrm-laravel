<?php

namespace App\Livewire\Communication;

use App\Services\Email\ModelesEmail;
use App\Services\WhatsApp\Parametres;
use App\Services\WhatsApp\Sms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📝 Modèles de messages, un onglet par canal :
 *  - WhatsApp : les textes des messages préparés tout seuls (whatsapp_modeles.texte) ;
 *  - SMS : leur version courte (whatsapp_modeles.texte_sms ; vide = le texte WhatsApp sans émojis) ;
 *  - E-mail : les modèles proposés dans « Écrire un e-mail » (email_modeles).
 * WhatsApp et SMS : permission « whatsapp » ; E-mail : permission « email ».
 */
#[Title('Modèles de messages')]
class Modeles extends Component
{
    public const ONGLETS = [
        'whatsapp' => ['WhatsApp', 'bi-whatsapp', 'whatsapp'],
        'sms' => ['SMS', 'bi-chat-left-text-fill', 'whatsapp'],
        'email' => ['E-mail', 'bi-envelope-fill', 'email'],
    ];

    /** Groupes des messages automatiques (selon le début du code). */
    public const GROUPES = [
        'client' => ['Clients', 'bi-person-heart'],
        'presta' => ['Prestataires', 'bi-music-note-beamed'],
        'admin' => ['Administration', 'bi-person-badge'],
        'fete' => ['Vœux des fêtes', 'bi-moon-stars'],
    ];

    #[Url(except: 'whatsapp')]
    public string $onglet = 'whatsapp';

    /** WhatsApp : [code => [texte, actif]] */
    public array $whatsapp = [];

    public string $urlEspaceClient = '';

    /** SMS : [code => texte] */
    public array $sms = [];

    /** E-mail : [id => [titre, sujet, message, actif]] */
    public array $emails = [];

    public array $nouvelEmail = ['titre' => '', 'sujet' => '', 'message' => ''];

    public function mount(): void
    {
        $this->authorize('messages-modeles');
        if (! Gate::allows(self::ONGLETS[$this->onglet][2] ?? 'x')) {
            $this->onglet = collect(self::ONGLETS)->keys()->first(fn ($o) => Gate::allows(self::ONGLETS[$o][2]));
        }
        $this->charger();
    }

    public function choisirOnglet(string $onglet): void
    {
        abort_unless(isset(self::ONGLETS[$onglet]), 404);
        $this->authorize(self::ONGLETS[$onglet][2]);
        $this->onglet = $onglet;
        $this->resetValidation();
        $this->charger();
    }

    public static function groupe(string $code): string
    {
        return match (true) {
            str_starts_with($code, 'fete_') => 'fete',
            str_starts_with($code, 'admin_') => 'admin',
            str_starts_with($code, 'presta_'), str_starts_with($code, 'limo_') => 'presta',
            default => 'client',
        };
    }

    private function charger(): void
    {
        match ($this->onglet) {
            'whatsapp' => [
                $this->whatsapp = DB::table('whatsapp_modeles')->orderBy('code')->get()
                    ->mapWithKeys(fn ($m) => [$m->code => ['texte' => $m->texte, 'actif' => (bool) $m->actif]])->all(),
                $this->urlEspaceClient = (string) Parametres::lire('url_espace_client', ''),
            ],
            'sms' => $this->sms = DB::table('whatsapp_modeles')->orderBy('code')->pluck('texte_sms', 'code')->map(fn ($t) => (string) $t)->all(),
            'email' => $this->emails = DB::table('email_modeles')->orderBy('titre')->get()
                ->mapWithKeys(fn ($m) => [$m->id => ['titre' => $m->titre, 'sujet' => $m->sujet, 'message' => $m->message, 'actif' => (bool) $m->actif]])->all(),
            default => null,
        };
    }

    // ─────────────── WhatsApp ───────────────

    public function enregistrerWhatsapp(): void
    {
        $this->authorize('whatsapp');
        $this->validate([
            'whatsapp.*.texte' => ['required', 'string', 'max:4000'],
            'urlEspaceClient' => ['nullable', 'regex:#^https?://[^\s<>"\']+$#i', 'max:255'],
        ], ['urlEspaceClient.regex' => 'Adresse invalide (exemple : https://www.queenpark.tn/espace-client/).'], ['whatsapp.*.texte' => 'texte']);
        DB::transaction(function () {
            foreach ($this->whatsapp as $code => $m) {
                DB::table('whatsapp_modeles')->where('code', (string) $code)->update(['texte' => trim($m['texte']), 'actif' => ! empty($m['actif'])]);
            }
            $url = trim($this->urlEspaceClient);
            Parametres::ecrire('url_espace_client', $url === '' ? '' : rtrim($url, '/').'/');
        });
        $this->charger();
        session()->now('succes', 'Textes WhatsApp enregistrés.');
    }

    // ─────────────── SMS ───────────────

    public function enregistrerSms(): void
    {
        $this->authorize('whatsapp');
        $this->validate(['sms.*' => ['nullable', 'string', 'max:1000']], attributes: ['sms.*' => 'texte SMS']);
        DB::transaction(function () {
            foreach ($this->sms as $code => $t) {
                $t = trim((string) $t);
                DB::table('whatsapp_modeles')->where('code', (string) $code)->update(['texte_sms' => $t === '' ? null : $t]);
            }
        });
        $this->charger();
        session()->now('succes', 'Textes SMS enregistrés.');
    }

    // ─────────────── E-mail ───────────────

    public function enregistrerEmails(): void
    {
        $this->authorize('email');
        $this->validate([
            'emails.*.titre' => ['required', 'string', 'max:100'],
            'emails.*.sujet' => ['required', 'string', 'max:200'],
            'emails.*.message' => ['required', 'string', 'max:10000'],
        ], attributes: ['emails.*.titre' => 'nom du modèle', 'emails.*.sujet' => 'sujet', 'emails.*.message' => 'message']);
        DB::transaction(function () {
            foreach ($this->emails as $id => $m) {
                DB::table('email_modeles')->where('id', (int) $id)->update(['titre' => trim($m['titre']), 'sujet' => trim($m['sujet']),
                    'message' => trim($m['message']), 'actif' => ! empty($m['actif']), 'updated_at' => now()]);
            }
        });
        $this->charger();
        session()->now('succes', 'Modèles d\'e-mail enregistrés.');
    }

    public function ajouterEmail(): void
    {
        $this->authorize('email');
        $d = $this->validate([
            'nouvelEmail.titre' => ['required', 'string', 'max:100'],
            'nouvelEmail.sujet' => ['required', 'string', 'max:200'],
            'nouvelEmail.message' => ['required', 'string', 'max:10000'],
        ], attributes: ['nouvelEmail.titre' => 'nom du modèle', 'nouvelEmail.sujet' => 'sujet', 'nouvelEmail.message' => 'message'])['nouvelEmail'];
        DB::table('email_modeles')->insert(array_map('trim', $d) + ['actif' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->reset('nouvelEmail');
        $this->charger();
        session()->now('succes', 'Modèle « '.trim($d['titre']).' » ajouté.');
    }

    public function supprimerEmail(int $id): void
    {
        $this->authorize('email');
        DB::table('email_modeles')->where('id', $id)->delete();
        $this->charger();
        session()->now('succes', 'Modèle supprimé.');
    }

    public function render()
    {
        $modeles = in_array($this->onglet, ['whatsapp', 'sms'], true)
            ? DB::table('whatsapp_modeles')->orderBy('code')->get(['code', 'titre', 'texte', 'actif'])->groupBy(fn ($m) => self::groupe($m->code))
            : collect();

        return view('livewire.communication.modeles', [
            'groupes' => collect(self::GROUPES)->filter(fn ($g, $k) => $modeles->has($k))->map(fn ($g, $k) => [...$g, $modeles[$k]]),
            'smsAllume' => Sms::config() !== null,
            'urlParDefaut' => route('client.connexion'),
            'variablesEmail' => ModelesEmail::VARIABLES,
        ]);
    }
}
