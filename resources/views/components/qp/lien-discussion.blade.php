@props(['reservation'])
{{-- Bouton « Discussion client » d'une fiche (permission messages), avec le nombre de messages non lus. --}}
@can('messages')
    @php $nonLus = \App\Models\MessageClient::where('id_reservation', $reservation->id)->where('auteur', 'client')->where('lu', false)->count(); @endphp
    <a href="{{ route('messages.discussion', $reservation->id) }}" wire:navigate
       class="mt-2 inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold print:hidden {{ $nonLus ? 'bg-amber-400 text-qp-900 hover:bg-amber-300' : 'bg-white/15 text-white hover:bg-white/25' }}">
        <i class="bi bi-chat-heart"></i> Discussion client
        @if ($nonLus)<span class="rounded-full bg-marque-900 px-1.5 text-xs text-white">{{ $nonLus }}</span>@endif
    </a>
@endcan
