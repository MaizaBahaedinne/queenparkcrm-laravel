{{-- Un lien de la navigation du haut ($cle, $routes, $nomRoute, $prestations, $lienNav) ; « prestations » ouvre un sous-menu. --}}
@php $actif = in_array($nomRoute, $routes, true); @endphp
@if ($cle === 'prestations')
    <div class="relative" x-data="{ o: false }" @mouseenter="o = true" @mouseleave="o = false" @keydown.escape.stop="o = false">
        <button type="button" @click="o = ! o" :aria-expanded="o" aria-controls="sous-menu-prestations" class="{{ $lienNav }} {{ $actif ? 'after:scale-x-100' : '' }} flex items-center gap-1.5"
            :class="haut && ! menu ? 'text-perle/85 hover:text-perle' : 'text-marque-950/70 hover:text-marque-950'">
            {{ __('vitrine.menu.prestations') }} <i class="bi bi-chevron-down text-[0.55rem] transition duration-300" :class="o && 'rotate-180'"></i>
        </button>
        <div id="sous-menu-prestations" x-show="o" x-cloak x-transition:enter="transition duration-500 ease-luxe" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
            class="absolute top-full w-72 pt-5 ltr:-left-6 rtl:-right-6">
            <ol class="border border-marque-950/10 bg-perle px-6 py-3 shadow-[0_30px_60px_-30px_rgb(33_21_39/0.45)]">
                @foreach ($prestations as [$route, $icone, $libelle, $ancre])
                    <li class="border-b border-marque-950/8 last:border-0">
                        <a href="{{ route($route).$ancre }}" class="group flex items-baseline gap-4 py-3.5">
                            <span class="font-titre text-sm text-or-500 italic">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="font-titre text-xl text-marque-950 transition duration-500 group-hover:translate-x-1 group-hover:text-marque-800 rtl:group-hover:-translate-x-1">{{ $libelle }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@else
    <a href="{{ route($routes[0]) }}" @if ($actif) aria-current="page" @endif class="{{ $lienNav }} {{ $actif ? 'after:scale-x-100' : '' }}"
        :class="haut && ! menu ? 'text-perle/85 hover:text-perle' : 'text-marque-950/70 hover:text-marque-950'">{{ __("vitrine.menu.$cle") }}</a>
@endif
