{{-- Logo Queen Park (Q couronné, haute définition) dans une tuile aubergine, proportions respectées.
     tuile=false : le Q seul (sur un fond déjà sombre). --}}
@props(['taille' => 'size-10', 'tuile' => true])
<span {{ $attributes->class([$taille, 'flex shrink-0 items-center justify-center',
    'rounded-xl bg-linear-to-br from-marque-800 to-[#211527] shadow-sm ring-1 ring-[#C3A477]/35' => $tuile]) }} aria-hidden="true">
    <img src="{{ asset('images/q-couronne.png') }}?v=1" alt="" @class(['w-auto object-contain', 'h-[70%]' => $tuile, 'h-full' => ! $tuile])>
</span>
