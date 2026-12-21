{{-- 🔗 Boutons de partage d'un article : simples liens (aucun script tiers), partage natif sur téléphone, copie du lien. --}}
@php
    $u = urlencode($url);
    $t = urlencode($titre);
    $reseaux = [
        'WhatsApp' => ['whatsapp', 'https://wa.me/?text='.urlencode($titre.' '.$url)],
        'Facebook' => ['facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$u],
        'X' => ['twitter-x', 'https://twitter.com/intent/tweet?url='.$u.'&text='.$t],
        'Telegram' => ['telegram', 'https://t.me/share/url?url='.$u.'&text='.$t],
    ];
@endphp
<div x-data="{ copie: false, natif: 'share' in navigator }" class="{{ $classe ?? '' }}">
    <p class="v-etiquette text-marque-950/50">{{ __('vitrine.blog.partager') }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-1.5">
        <button type="button" x-show="natif" x-cloak @click="navigator.share({ title: @js($titre), url: @js($url) }).catch(() => {})"
            class="inline-flex size-9 items-center justify-center rounded-full border border-marque-950/15 text-marque-900 transition hover:border-marque-800 hover:bg-marque-900 hover:text-perle"
            aria-label="{{ __('vitrine.blog.partager') }}" title="{{ __('vitrine.blog.partager') }}"><i class="bi bi-share"></i></button>
        @foreach ($reseaux as $nom => [$icone, $adresse])
            <a href="{{ $adresse }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex size-9 items-center justify-center rounded-full border border-marque-950/15 text-marque-900 transition hover:border-marque-800 hover:bg-marque-900 hover:text-perle"
                aria-label="{{ __('vitrine.blog.partager_sur', ['reseau' => $nom]) }}" title="{{ __('vitrine.blog.partager_sur', ['reseau' => $nom]) }}"><i class="bi bi-{{ $icone }}"></i></a>
        @endforeach
        <button type="button" @click="navigator.clipboard?.writeText(@js($url)).then(() => { copie = true; setTimeout(() => copie = false, 2500) })"
            class="inline-flex size-9 items-center justify-center rounded-full border border-marque-950/15 text-marque-900 transition hover:border-marque-800 hover:bg-marque-900 hover:text-perle"
            aria-label="{{ __('vitrine.blog.copier') }}" title="{{ __('vitrine.blog.copier') }}">
            <i class="bi" :class="copie ? 'bi-check2' : 'bi-link-45deg'"></i>
        </button>
        <span x-show="copie" x-cloak x-transition.opacity class="text-sm text-marque-800" role="status">{{ __('vitrine.blog.copie') }}</span>
    </div>
</div>
