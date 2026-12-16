@props(['titre', 'sujet', 'cible' => null, 'image' => null])
{{-- Bloc « Demander un devis » en bas d'une page (salle, artiste, photographe, limousine) : le formulaire est dans la page.
     Composition en deux pans : l'invitation sur l'aubergine (photo en filigrane), le formulaire sur le perle. --}}
@php
    $societe = config('queenpark.societe');
@endphp
<section id="devis" class="scroll-mt-20 grid lg:grid-cols-12">
    <div class="v-grain v-sombre relative isolate flex flex-col justify-between gap-12 overflow-hidden bg-nuit px-6 py-20 text-perle sm:px-12 lg:col-span-5 lg:px-16 lg:py-28">
        @if ($image)
            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 -z-20 size-full object-cover opacity-25">
            <div class="absolute inset-0 -z-10 bg-gradient-to-b from-nuit/60 via-nuit/80 to-nuit"></div>
        @endif
        <div>
            <p class="v-surtitre v-revele">{{ __('vitrine.demande.titre') }}</p>
            <h2 class="v-revele mt-7 font-titre text-4xl leading-[1.05] font-light sm:text-5xl" style="--d: 80ms">{{ $titre }}</h2>
            <p class="v-texte v-revele mt-6 max-w-sm" style="--d: 160ms">{{ __('vitrine.demande.sous_titre') }}</p>
        </div>
        <ul class="v-revele space-y-4 border-t border-perle/15 pt-8 text-sm" style="--d: 220ms">
            @foreach ($societe['telephones'] as $tel)
                <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="inline-flex items-center gap-4 font-titre text-2xl text-perle transition hover:text-or-300"><i class="bi bi-telephone text-base text-or-400"></i> <span dir="ltr">{{ $tel }}</span></a></li>
            @endforeach
            <li><a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-lien !text-perle"><i class="bi bi-whatsapp text-or-400"></i> {{ __('vitrine.contact.whatsapp') }}</a></li>
        </ul>
    </div>
    <div class="bg-perle px-6 py-16 sm:px-12 lg:col-span-7 lg:px-20 lg:py-28">
        <div class="mx-auto max-w-2xl">
            <livewire:vitrine.demande-devis :sujet="$sujet" :cible="$cible" :key="'devis-'.$sujet.'-'.$cible" />
        </div>
    </div>
</section>
