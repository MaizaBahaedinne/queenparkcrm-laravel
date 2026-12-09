{{-- Mise en page des pages Livewire du site vitrine (disponibilité, devis) --}}
<x-vitrine.page :titre="$title ?? null">
    {{ $slot }}
</x-vitrine.page>
