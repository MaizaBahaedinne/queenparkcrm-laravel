<?php

namespace App\Livewire\Personnel;

use App\Models\Utilisateur;
use App\Support\Modules;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Page d'attente d'un module pas encore migré vers Laravel.
 * Les droits d'accès sont déjà ceux du module : sans permission, réponse 403.
 */
class ModuleAMigrer extends Component
{
    /** Écrans propres à certains comptes (pas dans le menu). */
    private const ESPACES = [
        'espace_partenaire' => ['label' => 'Mon planning', 'icone' => 'bi-calendar-week', 'ancien' => 'index.php'],
    ];

    public string $module = '';

    public string $label = '';

    public string $icone = '';

    public string $lienAncien = '';

    public function mount(string $module): void
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = Auth::user();

        if (isset(self::ESPACES[$module])) {
            abort_unless($utilisateur->estPartenaire(), 403);
            $infos = self::ESPACES[$module];
            $this->lienAncien = rtrim(config('queenpark.ancienne_app_url'), '/').'/'.$infos['ancien'];
        } else {
            $infos = Modules::trouver($module);
            abort_if($infos === null, 404);
            abort_unless(Modules::accessible($utilisateur, $module), 403);
            if ($infos['route']) {
                $this->redirectRoute($infos['route']);

                return;
            }
            $this->lienAncien = Modules::urlAncienne($module);
        }

        $this->module = $module;
        $this->label = $infos['label'];
        $this->icone = $infos['icone'];
    }

    public function render()
    {
        return view('livewire.personnel.module-a-migrer')->title($this->label);
    }
}
