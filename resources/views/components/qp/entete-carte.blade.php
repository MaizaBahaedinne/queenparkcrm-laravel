@props(['titre', 'icone', 'teinte' => 'bg-qp-50 text-qp-700'])
{{-- En-tête de carte : pastille d'icône teintée, titre, et à droite ce qu'on y met (choix de l'année, bouton…). --}}
<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 px-5 pb-2 pt-4']) }}>
    <h2 class="flex min-w-0 items-center gap-2.5 text-[15px] font-medium text-slate-700">
        <span class="qp-pastille size-9 text-base {{ $teinte }}"><i class="bi {{ $icone }}"></i></span>
        <span class="truncate">{{ $titre }}</span>
    </h2>
    {{ $slot }}
</div>
