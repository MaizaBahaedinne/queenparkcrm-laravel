{{-- Une ligne du menu latéral : lien, ou « bientôt » (module pas encore développé). --}}
@php
    use App\Support\Modules;
    $actif = Modules::actif($cle);
    $classes = $sousMenu ? 'px-3 py-2' : 'px-3 py-2.5';
@endphp
@if (Modules::bientot($cle))
    <span class="flex cursor-default items-center gap-3 rounded-lg {{ $classes }} text-sm font-medium text-qp-200/60" title="En cours de développement">
        <i class="bi {{ $module['icone'] }} text-base"></i>
        <span class="flex-1">{{ $module['label'] }}</span>
        <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide">bientôt</span>
    </span>
@else
    <a href="{{ Modules::url($cle) }}" wire:navigate @class([
        'flex items-center gap-3 rounded-lg text-sm font-medium transition', $classes,
        'bg-white text-qp-800 shadow-sm' => $actif,
        'text-qp-100 hover:bg-white/10 hover:text-white' => ! $actif,
    ]) @if ($actif) aria-current="page" @endif>
        <i class="bi {{ $module['icone'] }} text-base"></i>
        <span class="flex-1">{{ $module['label'] }}</span>
        @if ($cle === 'messages' && ($nbMessages = \App\Services\Messages\MessagesClientsService::nombreNonLus()))
            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-qp-900" title="Messages non lus">{{ $nbMessages }}</span>
        @endif
        @unless ($module['route'])
            <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $actif ? 'text-qp-700 bg-qp-100' : 'text-qp-100' }}" title="Pas encore migré">bientôt</span>
        @endunless
    </a>
@endif
