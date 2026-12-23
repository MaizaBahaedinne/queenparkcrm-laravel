<?php

namespace App\Livewire\Partenaire;

use App\Models\Chanteur;
use App\Models\TarifMusiciens;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Espace troupe : les chanteurs avec leur prix, et les packs proposés (prix selon le nombre de musiciens). */
#[Layout('layouts.partenaire')]
class Catalogue extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::user()->peutVoir('troupe'), 403);
    }

    public function render()
    {
        return view('livewire.partenaire.catalogue', [
            'chanteurs' => Chanteur::query()->tries()->get(),
            'packs' => TarifMusiciens::query()->orderBy('nombre')->get(),
        ])->title('Chanteurs et packs');
    }
}
