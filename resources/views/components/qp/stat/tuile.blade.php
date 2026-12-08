@props(['titre', 'icone' => null, 'valeur', 'sous' => null, 'couleur' => 'text-qp-900', 'bord' => 'border-marque-800'])
{{-- Chiffre clé : titre, grand nombre, explication. --}}
<div {{ $attributes->merge(['class' => "qp-carte border-l-4 $bord p-5 break-inside-avoid"]) }}>
    <p class="text-sm font-medium text-gray-500">@if ($icone)<i class="bi {{ $icone }}"></i> @endif{{ $titre }}</p>
    <p class="mt-1 text-2xl font-bold tabular-nums {{ $couleur }}">{{ $valeur }}</p>
    @if ($sous)<p class="mt-0.5 text-xs text-gray-500">{{ $sous }}</p>@endif
    {{ $slot }}
</div>
