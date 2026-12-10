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

    <section class="py-20">
        <div class="v-conteneur max-w-3xl">
            @if ($questions->isEmpty())
                <p class="text-center text-slate-500">{{ __('vitrine.faq.vide') }}</p>
            @else
                <div class="divide-y divide-marque-100 overflow-hidden rounded-3xl bg-white shadow-[0_20px_60px_-30px_rgb(75_31_92/0.35)] ring-1 ring-marque-100">
                    @foreach ($questions as $q)
                        <details class="group" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 text-start font-titre text-lg text-marque-900 transition hover:bg-marque-50/60 [&::-webkit-details-marker]:hidden">
                                <span>{{ $q->traduit('question', $l) }}</span>
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-marque-50 text-marque-700 transition group-open:rotate-45 group-open:bg-or-400 group-open:text-white" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                            </summary>
                            <div class="px-6 pb-6 leading-relaxed whitespace-pre-line text-slate-600">{{ $q->traduit('reponse', $l) }}</div>
                        </details>
                    @endforeach
                </div>
            @endif

            <div class="mt-12 rounded-3xl bg-marque-900 px-6 py-8 text-center text-white">
                <p class="font-titre text-2xl">{{ __('vitrine.faq.autre') }}</p>
                <p class="mt-1 text-marque-100">{{ __('vitrine.faq.autre_texte') }}</p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-emerald-500 px-6 py-3 font-semibold text-white transition hover:bg-emerald-600"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    <a href="{{ route('vitrine.devis') }}" class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 font-semibold text-marque-900 transition hover:bg-or-100">{{ __('vitrine.faq.devis') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-vitrine.page>
