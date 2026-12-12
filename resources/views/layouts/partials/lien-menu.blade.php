{{-- Une ligne du menu latéral (fond violet) : lien, ou « bientôt » (module pas encore développé).
     Menu réduit (data-etroit sur le menu) : seule l'icône reste, le nom s'affiche en bulle au survol. --}}
@php
    use App\Support\Modules;
    $actif = Modules::actif($cle);
    $survol = 'if (! (panneau || menuOuvert)) bulle = { texte: '.\Illuminate\Support\Js::from($module['label']).', y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }';
@endphp
@if (Modules::bientot($cle))
    <span class="flex cursor-default items-center gap-3 rounded-lg px-3 py-2 text-white/40 group-data-[etroit=true]/menu:justify-center" title="En cours de développement"
        x-on:mouseenter="{{ $survol }}" x-on:mouseleave="bulle.texte = ''">
        <i class="bi {{ $module['icone'] }} text-base"></i>
        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $module['label'] }}</span>
        <span class="qp-badge bg-white/10 text-[10px] text-white/60 uppercase group-data-[etroit=true]/menu:hidden">bientôt</span>
    </span>
@else
    <a href="{{ Modules::url($cle) }}" wire:navigate @class([
        'relative flex items-center gap-3 rounded-lg px-3 py-2 tracking-wide transition duration-200 group-data-[etroit=true]/menu:justify-center',
        'bg-white font-semibold text-marque-800 shadow-md shadow-marque-950/25' => $actif,
        'text-marque-100 hover:bg-white/10 hover:text-white' => ! $actif,
    ]) @if ($actif) aria-current="page" @endif aria-label="{{ $module['label'] }}"
        x-on:mouseenter="{{ $survol }}" x-on:mouseleave="bulle.texte = ''">
        <i @class(['bi text-base', $module['icone'], 'text-qp-700' => $actif, 'text-marque-300' => ! $actif])></i>
        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $module['label'] }}</span>
        @if ($cle === 'messages' && ($nbMessages = \App\Services\Messages\MessagesClientsService::nombreNonLus()))
            <span class="qp-badge bg-amber-400 font-semibold text-amber-950 group-data-[etroit=true]/menu:absolute group-data-[etroit=true]/menu:-top-1 group-data-[etroit=true]/menu:-right-1 group-data-[etroit=true]/menu:px-1.5" title="Messages non lus">{{ $nbMessages }}</span>
        @endif
        @if ($cle === 'sav' && ($nbSav = \App\Services\Sav\SavService::nombreNonLus()))
            <span class="qp-badge bg-amber-400 font-semibold text-amber-950 group-data-[etroit=true]/menu:absolute group-data-[etroit=true]/menu:-top-1 group-data-[etroit=true]/menu:-right-1 group-data-[etroit=true]/menu:px-1.5" title="Demandes à traiter">{{ $nbSav }}</span>
        @endif
    </a>
@endif
