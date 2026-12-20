@php $l = app()->getLocale(); @endphp
<a href="{{ route('vitrine.article', ['slug' => $a->slug]) }}" class="group block">
    <div class="aspect-[4/3] overflow-hidden bg-marque-900">
        <x-vitrine.image :src="$a->urlImage()" :alt="$a->texte('titre', $l)" classe="transition duration-[1.6s] ease-luxe group-hover:scale-105" />
    </div>
    <p class="v-etiquette mt-6 text-or-700">{{ __('vitrine.blog.type.'.$a->type) }} · {{ __('vitrine.blog.minutes', ['n' => $a->minutes($l)]) }}</p>
    <h3 class="mt-3 font-titre text-2xl leading-snug text-marque-950 transition group-hover:text-marque-800 sm:text-3xl">{{ $a->texte('titre', $l) }}</h3>
    <p class="v-texte mt-3 line-clamp-3">{{ $a->resume($l) }}</p>
</a>
