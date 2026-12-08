{{-- Une ligne du panneau de menu : lien, ou « bientôt » (module pas encore développé). --}}
@php
    use App\Support\Modules;
    $actif = Modules::actif($cle);
@endphp
@if (Modules::bientot($cle))
    <span class="flex cursor-default items-center gap-3 rounded-lg px-3 py-2 text-slate-400" title="En cours de développement">
        <i class="bi {{ $module['icone'] }} text-base"></i>
        <span class="flex-1">{{ $module['label'] }}</span>
        <span class="qp-badge bg-slate-100 text-[10px] uppercase text-slate-500">bientôt</span>
    </span>
@else
    <a href="{{ Modules::url($cle) }}" wire:navigate @class([
        'group flex items-center gap-3 rounded-lg px-3 py-2 tracking-wide transition duration-200',
        'bg-qp-50 font-medium text-qp-800' => $actif,
        'text-slate-600 hover:translate-x-0.5 hover:bg-slate-50 hover:text-qp-800' => ! $actif,
    ]) @if ($actif) aria-current="page" @endif>
        <i @class(['bi text-base transition', $module['icone'], 'text-qp-700' => $actif, 'text-slate-400 group-hover:text-qp-700' => ! $actif])></i>
        <span class="flex-1">{{ $module['label'] }}</span>
        @if ($cle === 'messages' && ($nbMessages = \App\Services\Messages\MessagesClientsService::nombreNonLus()))
            <span class="qp-badge bg-amber-100 font-semibold text-amber-800" title="Messages non lus">{{ $nbMessages }}</span>
        @endif
        @if ($actif)<span class="size-1.5 rounded-full bg-marque-700"></span>@endif
    </a>
@endif
