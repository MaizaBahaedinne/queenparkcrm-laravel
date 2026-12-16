@php
    $l = app()->getLocale();
    // Données structurées FAQPage : Google et les moteurs IA lisent les questions et réponses telles quelles.
    $schemaFaq = $questions->isEmpty() ? [] : [[
        '@type' => 'FAQPage', '@id' => url()->current().'#faq', 'inLanguage' => $l,
        'mainEntity' => $questions->map(fn ($q) => [
            '@type' => 'Question', 'name' => $q->traduit('question', $l),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q->traduit('reponse', $l)],
        ])->values()->all(),
    ]];
    $whatsapp = 'https://wa.me/'.config('queenpark.societe.whatsapp');
@endphp
<x-vitrine.page :titre="__('vitrine.faq.titre')" :description="__('vitrine.faq.intro')" :json-ld="$schemaFaq">
    <x-vitrine.bandeau page="faq" :surtitre="__('vitrine.menu.faq')" :titre="__('vitrine.faq.titre')" :intro="__('vitrine.faq.intro')" />

    <section class="py-24 lg:py-32">
        <div class="v-conteneur grid gap-16 lg:grid-cols-12">
            {{-- Colonne de gauche : on peut toujours nous poser la question directement --}}
            <aside class="lg:col-span-4">
                <div class="lg:sticky lg:top-28">
                    <p class="v-surtitre">{{ __('vitrine.menu.faq') }}</p>
                    <p class="v-chapeau mt-8">{{ __('vitrine.faq.autre') }}</p>
                    <p class="v-texte mt-4">{{ __('vitrine.faq.autre_texte') }}</p>
                    <div class="mt-8 flex flex-col items-start gap-5">
                        <a href="{{ route('vitrine.devis') }}" class="v-bouton">{{ __('vitrine.faq.devis') }}</a>
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="v-lien"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    </div>
                </div>
            </aside>

            <div class="lg:col-span-7 lg:col-start-6">
                @if ($questions->isEmpty())
                    <p class="v-chapeau">{{ __('vitrine.faq.vide') }}</p>
                @else
                    <div class="border-t border-marque-950/15">
                        @foreach ($questions as $q)
                            <details class="group border-b border-marque-950/15" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-baseline gap-6 py-8 text-start [&::-webkit-details-marker]:hidden">
                                    <span class="font-titre text-sm text-or-700 italic">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="flex-1 font-titre text-2xl leading-snug font-light text-marque-950 transition group-hover:text-marque-800 sm:text-3xl">{{ $q->traduit('question', $l) }}</span>
                                    <span class="relative size-4 shrink-0 self-center" aria-hidden="true"><span class="absolute top-1/2 h-px w-4 bg-marque-950"></span><span class="absolute top-1/2 h-px w-4 rotate-90 bg-marque-950 transition duration-500 group-open:rotate-0"></span></span>
                                </summary>
                                <div class="v-texte pb-9 whitespace-pre-line ps-12">{{ $q->traduit('reponse', $l) }}</div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-vitrine.page>
