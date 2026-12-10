@props(['titre', 'sujet', 'cible' => null, 'image' => null])
{{-- Bloc « Demander un devis » en bas d'une page (salle, artiste, photographe, limousine) : le formulaire est dans la page. --}}
@php
    $societe = config('queenpark.societe');
@endphp
<section id="devis" class="scroll-mt-24 px-4 py-20 sm:px-6">
    <div class="v-grain v-revele relative isolate mx-auto grid max-w-6xl overflow-hidden rounded-[2.5rem] bg-nuit text-white shadow-2xl shadow-marque-950/30 lg:grid-cols-[1fr_1.15fr]" data-effet="zoom">
        @if ($image)
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover opacity-20 lg:w-1/2">
        @endif
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_10%_0%,rgb(135_82_157/0.6),transparent_55%),radial-gradient(circle_at_40%_100%,rgb(201_161_59/0.3),transparent_50%)]"></div>
        <div class="flex flex-col justify-center p-8 sm:p-12">
            <p class="v-surtitre !text-or-300">{{ __('vitrine.demande.titre') }}</p>
            <h2 class="mt-4 font-titre text-3xl leading-tight sm:text-4xl">{{ $titre }}</h2>
            <p class="mt-4 text-marque-200">{{ __('vitrine.demande.sous_titre') }}</p>
            <ul class="mt-8 space-y-3 text-sm">
                @foreach ($societe['telephones'] as $tel)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="inline-flex items-center gap-3 text-white/90 transition hover:text-or-300"><span class="flex size-10 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/15"><i class="bi bi-telephone"></i></span> <span dir="ltr">{{ $tel }}</span></a></li>
                @endforeach
                <li><a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-3 text-white/90 transition hover:text-or-300"><span class="flex size-10 items-center justify-center rounded-full bg-[#25d366]/20 text-[#25d366] ring-1 ring-[#25d366]/30"><i class="bi bi-whatsapp"></i></span> {{ __('vitrine.contact.whatsapp') }}</a></li>
            </ul>
        </div>
        <div class="bg-creme p-6 text-slate-700 sm:p-10 lg:rounded-s-[2.5rem]">
            <livewire:vitrine.demande-devis :sujet="$sujet" :cible="$cible" :key="'devis-'.$sujet.'-'.$cible" />
        </div>
    </div>
</section>
