{{-- Mise en page des pages Livewire du site vitrine (disponibilité, devis, programmer).
     transparent : false pour une page à fond clair (l'en-tête est alors opaque dès le haut). --}}
<x-vitrine.page :titre="$title ?? null" :transparent="$transparent ?? true">
    {{ $slot }}
</x-vitrine.page>
