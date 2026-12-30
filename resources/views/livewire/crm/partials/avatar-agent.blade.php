{{-- Avatar d'un compte (photo, sinon initiales). Variable : $a (Utilisateur). --}}
@php $photoAgent = $a->urlAvatarAffiche(); @endphp
@if ($photoAgent)
    <img src="{{ $photoAgent }}" alt="" class="size-7 shrink-0 rounded-full object-cover ring-2 ring-white">
@else
    <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-[#C3A477] text-[11px] font-bold text-[#211527]" aria-hidden="true">{{ $a->initiales }}</span>
@endif
