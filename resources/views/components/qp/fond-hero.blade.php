{{-- 🖼 Photo de fond d'un en-tête (hero) : la salle réservée, ou la photo du service (voir PhotoHero).
     Le parent doit avoir « relative isolate overflow-hidden ». Voile sombre pour garder le texte lisible. --}}
@props(['reservation' => null, 'photo' => null])
@php($photo ??= $reservation ? app(\App\Services\EspaceClient\PhotoHero::class)->pour($reservation) : null)
@if ($photo)
    <img src="{{ $photo }}" alt="" class="pointer-events-none absolute inset-0 -z-10 size-full object-cover" loading="lazy" aria-hidden="true">
    <span class="pointer-events-none absolute inset-0 -z-10 bg-[#211527]/70" aria-hidden="true"></span>
    <span class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-r from-[#211527]/90 via-[#211527]/50 to-transparent" aria-hidden="true"></span>
    <span class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-28 bg-gradient-to-b from-[#211527]/90 to-transparent" aria-hidden="true"></span>
@endif
