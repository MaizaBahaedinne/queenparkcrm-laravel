<?php

namespace App\Livewire\Statistiques;

use App\Services\Statistiques\UsageEspaceClient;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📊 Usage de l'espace client par nos clients : adoption, visites, pages, actions, parcours,
 * invitations envoyées et ouvertes, moment avant la fête, appareils. Pour juger l'efficacité de l'interface.
 */
#[Title("Usage de l'espace client")]
class EspaceClient extends Component
{
    public const PERIODES = ['30' => '30 derniers jours', '90' => '3 derniers mois', '365' => '12 derniers mois', 'tout' => 'Depuis le début'];

    #[Url(except: '90')]
    public string $periode = '90';

    public function mount(): void
    {
        $this->authorize('statistiques');
        if (! isset(self::PERIODES[$this->periode])) {
            $this->periode = '90';
        }
    }

    public function render(UsageEspaceClient $usage)
    {
        $depuis = ctype_digit($this->periode) ? Carbon::today()->subDays((int) $this->periode) : null;

        return view('livewire.statistiques.espace-client', [
            's' => $usage->calculer($depuis),
            'debutJournal' => \Illuminate\Support\Facades\DB::table('espace_client_journal')->min('cree_le'),
        ]);
    }
}
