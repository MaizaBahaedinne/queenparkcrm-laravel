{{-- 🖼 Photo de fond d'un en-tête (hero) : la salle réservée, ou la photo du service (voir PhotoHero).
     Le parent doit avoir « relative isolate overflow-hidden ». Voile sombre pour garder le texte lisible. --}}
@props(['reservation' => null, 'photo' => null])
@php($photo ??= $reservation ? app(\App\Services\EspaceClient\PhotoHero::class)->pour($reservation) : null)
@if ($photo)
    <img src="{{ $photo }}" alt="" class="pointer-events-none absolute inset-0 -z-10 size-full object-cover" loading="lazy" aria-hidden="true">
    <span class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-r from-[#211527]/95 via-[#211527]/80 to-[#211527]/35" aria-hidden="true"></span>
@endif
