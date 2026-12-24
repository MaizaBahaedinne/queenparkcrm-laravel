{{-- Une ligne du menu flottant (fond aubergine) : lien, ou « bientôt » (module pas encore développé).
     $sous = true : sous-page d'une rubrique (texte seul, trait champagne à gauche) ; sinon ligne principale avec icône.
     $recherche : texte comparé à la recherche du menu (Ctrl K).
     Menu réduit (data-etroit sur le menu) : seule l'icône reste, le nom s'affiche en bulle au survol. --}}
@php
    use App\Support\Modules;
    $sous ??= false;
    $actif = Modules::actif($cle);
    $survol = 'if (! (panneau || menuOuvert)) bulle = { texte: '.\Illuminate\Support\Js::from($module['label']).', y: $el.getBoundingClientRect().top + $el.offsetHeight / 2 }';
    $filtre = 'correspond('.\Illuminate\Support\Js::from($recherche ?? $module['label']).')';
@endphp
@if (Modules::bientot($cle))
    <span x-show="{{ $filtre }}" @class([
        'flex cursor-default items-center gap-3 text-white/35 group-data-[etroit=true]/menu:justify-center',
        'rounded-lg py-1.5 ps-1' => $sous, 'rounded-xl px-3 py-2.5' => ! $sous,
    ]) title="En cours de développement" x-on:mouseenter="{{ $survol }}" x-on:mouseleave="bulle.texte = ''">
        @unless ($sous)<i class="bi {{ $module['icone'] }} text-base"></i>@endunless
        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $module['label'] }}</span>
        <span class="qp-badge bg-white/10 text-[10px] text-white/55 uppercase group-data-[etroit=true]/menu:hidden">bientôt</span>
    </span>
@elseif ($sous)
    <a href="{{ Modules::url($cle) }}" wire:navigate x-show="{{ $filtre }}" @class([
        'relative flex items-center gap-2 rounded-lg py-1.5 ps-1 pe-2 transition duration-200',
        'font-medium text-[#C3A477]' => $actif,
        'text-[#cbbfce] hover:text-white' => ! $actif,
    ]) @if ($actif) aria-current="page" @endif aria-label="{{ $module['label'] }}">
        <span class="flex-1 truncate">{{ $module['label'] }}</span>
        @if ($alerte = \App\Support\AlertesMenu::pour($cle))
            <span @class(['qp-badge font-semibold', 'bg-red-600 text-white' => $alerte['urgent'] ?? false, 'bg-[#C3A477] text-[#211527]' => ! ($alerte['urgent'] ?? false)]) title="{{ $alerte['titre'] }}">{{ $alerte['nombre'] }}</span>
        @endif
    </a>
@else
    <a href="{{ Modules::url($cle) }}" wire:navigate x-show="{{ $filtre }}" @class([
        'relative flex items-center gap-3 rounded-xl px-3 py-2.5 transition duration-200 group-data-[etroit=true]/menu:justify-center group-data-[etroit=true]/menu:px-0',
        'bg-[#F8F5F0] font-semibold text-[#211527] shadow-sm' => $actif,
        'hover:bg-white/[0.06] hover:text-white' => ! $actif,
    ]) @if ($actif) aria-current="page" @endif aria-label="{{ $module['label'] }}"
        x-on:mouseenter="{{ $survol }}" x-on:mouseleave="bulle.texte = ''">
        <i @class(['bi text-base group-data-[etroit=true]/menu:text-lg', $module['icone'], 'text-[#4B1F5C]' => $actif])></i>
        <span class="flex-1 truncate group-data-[etroit=true]/menu:hidden">{{ $module['label'] }}</span>
        @if ($alerte = \App\Support\AlertesMenu::pour($cle))
            <span @class(['qp-badge font-semibold group-data-[etroit=true]/menu:absolute group-data-[etroit=true]/menu:-top-1 group-data-[etroit=true]/menu:-right-1 group-data-[etroit=true]/menu:px-1.5',
                'bg-red-600 text-white' => $alerte['urgent'] ?? false, 'bg-[#C3A477] text-[#211527]' => ! ($alerte['urgent'] ?? false)]) title="{{ $alerte['titre'] }}">{{ $alerte['nombre'] }}</span>
        @endif
    </a>
@endif
