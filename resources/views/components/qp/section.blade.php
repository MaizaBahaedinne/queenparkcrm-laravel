@props(['titre', 'icone' => null])
<section {{ $attributes->merge(['class' => 'qp-carte p-5 sm:p-6']) }}>
    <h2 class="mb-4 flex items-center gap-2 font-semibold text-qp-900">
        @if ($icone)<i class="bi {{ $icone }} text-qp-600"></i>@endif {{ $titre }}
    </h2>
    {{ $slot }}
</section>
