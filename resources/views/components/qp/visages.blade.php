@props(['champ', 'titre', 'arabe' => null])
{{--
    Note de 1 à 5 avec des visages (pensé pour le téléphone) : le visage choisi est en couleur et un peu plus grand,
    les autres restent en noir et blanc. Relié à la propriété Livewire $champ.
--}}
@php
    $visages = [1 => ['😡', 'Très mauvais', 'text-red-600'], 2 => ['😕', 'Mauvais', 'text-orange-600'], 3 => ['😐', 'Moyen', 'text-amber-600'],
        4 => ['🙂', 'Bien', 'text-lime-600'], 5 => ['😍', 'Excellent', 'text-emerald-600']];
@endphp
<fieldset x-data="{ note: $wire.entangle('{{ $champ }}') }" {{ $attributes }}>
    <legend class="mb-2 block w-full text-center text-base font-semibold text-qp-900 sm:text-lg">{{ $titre }} @if ($arabe)<span class="block text-sm font-normal text-gray-500" dir="rtl" lang="ar">({{ $arabe }})</span>@endif</legend>
    <div class="grid grid-cols-5 gap-1.5" role="radiogroup" aria-label="{{ $titre }}">
        @foreach ($visages as $n => [$emoji, $libelle, $couleur])
            <label class="flex cursor-pointer flex-col items-center gap-1 rounded-2xl border-2 px-1 py-2.5 transition duration-200 select-none has-focus-visible:ring-2 has-focus-visible:ring-qp-400"
                :class="note == {{ $n }} ? 'border-current bg-surface shadow-douce {{ $couleur }}' : 'border-transparent bg-slate-50 text-gray-400 hover:bg-slate-100'">
                <input type="radio" x-model.number="note" value="{{ $n }}" class="sr-only" aria-label="{{ $titre }} : {{ $libelle }} ({{ $n }} sur 5)">
                <span aria-hidden="true" class="text-5xl leading-none transition duration-200 sm:text-[2.75rem]"
                    :class="note == {{ $n }} ? 'scale-110 grayscale-0 opacity-100' : 'grayscale opacity-45'">{{ $emoji }}</span>
                <span class="text-center text-[11px] leading-tight font-semibold">{{ $libelle }}</span>
            </label>
        @endforeach
    </div>
    @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
</fieldset>
