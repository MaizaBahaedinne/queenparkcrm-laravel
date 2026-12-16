<?php

namespace App\Livewire\Crm;

use App\Services\Crm\BaseClients;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** 👥 CRM · base clients : tous les clients (tirés des contrats), leurs chiffres, recherche, filtres, export. */
#[Title('Clients')]
class Clients extends Component
{
    use WithPagination;

    public const FILTRES = [
        'tous' => ['Tous', 'bi-people'],
        'a_venir' => ['Fête à venir', 'bi-calendar-event'],
        'passes' => ['Fête passée', 'bi-clock-history'],
        'fideles' => ['Fidèles (2 contrats ou +)', 'bi-heart'],
        'reste' => ['Reste à payer', 'bi-cash-coin'],
        'annules' => ['Annulés', 'bi-x-circle'],
    ];

    public const TRIS = ['recent' => 'Derniers contrats', 'prochaine' => 'Prochaine fête', 'ca' => "Chiffre d'affaires", 'nom' => 'Nom'];

    #[Url(except: 'tous')]
    public string $filtre = 'tous';

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    #[Url(except: 'recent')]
    public string $tri = 'recent';

    private ?BaseClients $base = null;

    /** Une seule lecture des contrats par requête. */
    private function base(): BaseClients
    {
        return $this->base ??= app(BaseClients::class);
    }

    public function mount(): void
    {
        $this->authorize('crm');
    }

    public function updated(string $champ): void
    {
        if (in_array($champ, ['filtre', 'recherche', 'tri'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function statistiques(): array
    {
        return $this->base()->statistiques();
    }

    /** Clients du filtre et de la recherche, triés. */
    private function liste(): Collection
    {
        $q = mb_strtolower(trim($this->recherche));
        $tel = ContratsClient::normaliser($q);

        $liste = $this->base()->clients()
            ->filter(fn ($c) => match ($this->filtre) {
                'a_venir' => $c->prochaine !== null,
                'passes' => $c->nb > 0 && $c->prochaine === null,
                'fideles' => $c->nb >= 2,
                'reste' => $c->reste > 0,
                'annules' => $c->nb === 0,
                default => true,
            })
            ->filter(function ($c) use ($q, $tel) {
                if ($q === '') {
                    return true;
                }
                $texte = mb_strtolower($c->nom.' '.$c->cin.' '.$c->email.' '.$c->contrats->pluck('noms_maries')->join(' '));
                $tels = collect([$c->telephone, $c->telephone2, $c->whatsapp])->map(fn ($t) => preg_replace('/\D+/', '', (string) $t))->join(' ');

                return str_contains($texte, $q) || ($tel && str_contains($tels, $tel)) || (preg_match('/^\d{3,}$/', $q) && str_contains($tels, $q));
            });

        return (match ($this->tri) {
            'prochaine' => $liste->sortBy(fn ($c) => $c->prochaine ?? '9999'),
            'ca' => $liste->sortByDesc('ca'),
            'nom' => $liste->sortBy(fn ($c) => mb_strtolower($c->nom)),
            default => $liste,
        })->values();
    }

    /** Export CSV (Excel) des clients du filtre en cours. */
    public function exporter(): StreamedResponse
    {
        $this->authorize('crm');
        $liste = $this->liste();

        return response()->streamDownload(function () use ($liste) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // UTF-8 pour Excel
            fputcsv($f, ['Nom', 'CIN', 'Téléphone', 'Téléphone 2', 'E-mail', 'Wilaya', 'Source', 'Contrats', 'Annulés', 'Total (TND)', 'Payé (TND)', 'Reste (TND)',
                'Première fête', 'Dernière fête', 'Prochaine fête', 'Services'], ';');
            foreach ($liste as $c) {
                fputcsv($f, [$c->nom, $c->cin, $c->telephone, $c->telephone2, $c->email, $c->wilaya, $c->source, $c->nb, $c->nb_annules,
                    number_format($c->ca, 3, ',', ''), number_format($c->paye, 3, ',', ''), number_format($c->reste, 3, ',', ''),
                    $c->premiere, $c->derniere, $c->prochaine, implode(', ', $c->services)], ';');
            }
            fclose($f);
        }, 'clients-queen-park-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $liste = $this->liste();
        $page = $this->getPage();
        $clients = new LengthAwarePaginator($liste->forPage($page, 25)->values(), $liste->count(), 25, $page, ['path' => route('crm.clients')]);
        $tous = $this->base()->clients();

        return view('livewire.crm.clients', [
            'clients' => $clients,
            'compteurs' => [
                'tous' => $tous->count(), 'a_venir' => $tous->whereNotNull('prochaine')->count(),
                'passes' => $tous->filter(fn ($c) => $c->nb > 0 && $c->prochaine === null)->count(),
                'fideles' => $tous->where('nb', '>=', 2)->count(), 'reste' => $tous->where('reste', '>', 0)->count(), 'annules' => $tous->where('nb', 0)->count(),
            ],
        ]);
    }
}
