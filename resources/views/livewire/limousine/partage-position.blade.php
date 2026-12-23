<div class="mx-auto flex min-h-dvh max-w-lg flex-col">
    <header class="flex items-center gap-3 bg-[#211527] px-4 py-3 text-white" style="padding-top: max(.75rem, env(safe-area-inset-top))">
        <img src="{{ asset('images/q-couronne.png') }}" alt="" class="h-9 w-auto rounded-md bg-[#4B1F5C] p-1">
        <div class="min-w-0">
            <p class="font-bold">Votre limousine Queen Park</p>
            @if ($voiture)<p class="truncate text-xs text-white/60">{{ $voiture }}</p>@endif
        </div>
    </header>

    @if (! $valide)
        <div class="m-4 rounded-2xl bg-white p-6 text-center shadow-sm">
            <i class="bi bi-clock-history text-4xl text-gray-400"></i>
            <p class="mt-2 text-lg font-bold">Ce lien n'est plus valable</p>
            <p class="mt-1 text-sm text-gray-500">La course est terminée, ou le lien a expiré. Pour toute question, appelez votre chauffeur.</p>
            <p class="mt-2 text-sm text-gray-500" dir="rtl" lang="ar">هذا الرابط لم يعد صالحًا.</p>
        </div>
    @else
        <div x-data="partageClient(@js($initial))" class="flex flex-1 flex-col">
            {{-- Où en est la limousine --}}
            <section class="bg-white px-4 py-4 shadow-sm">
                <template x-if="d.statut === 'en_route'">
                    <div>
                        <p class="text-sm font-semibold text-gray-500">Votre chauffeur est en route <span dir="rtl" lang="ar">· السائق في الطريق</span></p>
                        <p class="mt-1 text-3xl font-black text-[#4B1F5C]" x-show="d.eta">Arrivée vers <span x-text="d.eta"></span></p>
                        <p class="text-sm text-gray-600" x-show="d.dans !== null">dans <span x-text="dureeTexte(d.dans)"></span></p>
                    </div>
                </template>
                <template x-if="d.statut === 'arrive'">
                    <div>
                        <p class="text-2xl font-black text-emerald-700"><i class="bi bi-geo-alt-fill"></i> Votre chauffeur est arrivé</p>
                        <p class="text-sm text-gray-600" dir="rtl" lang="ar">السائق وصل</p>
                    </div>
                </template>
                <template x-if="d.statut === 'bientot'">
                    <div>
                        <p class="text-xl font-black">Votre chauffeur se prépare</p>
                        <p class="text-sm text-gray-600">Il vous préviendra au départ. <span dir="rtl" lang="ar">السائق يستعد</span></p>
                    </div>
                </template>
                <template x-if="d.statut === 'termine' || d.statut === 'expire'">
                    <div>
                        <p class="text-xl font-black">Course terminée</p>
                        <p class="text-sm text-gray-600">Merci et belle fête ! <span dir="rtl" lang="ar">مبروك</span></p>
                    </div>
                </template>
                <p x-show="d.point && d.statut !== 'termine'" class="mt-2 text-sm text-gray-500"><i class="bi bi-pin-map-fill text-[#4B1F5C]"></i> Point de prise en charge : <b class="text-gray-800" x-text="d.point"></b></p>
            </section>

            <div wire:ignore x-ref="carte" class="relative z-0 min-h-72 flex-1 bg-gray-200"></div>

            {{-- Partage de la position --}}
            <section class="space-y-3 bg-white px-4 py-4 shadow-[0_-4px_16px_rgba(0,0,0,.08)]" style="padding-bottom: max(1rem, env(safe-area-inset-bottom))" x-show="d.statut !== 'termine' && d.statut !== 'expire'">
                <template x-if="!partage">
                    <div class="space-y-3">
                        <p class="text-sm text-gray-600">Partagez votre position pour que votre chauffeur vous trouve facilement.
                            <span class="mt-1 block" dir="rtl" lang="ar">شاركوا موقعكم باش السائق يلقاكم بسهولة.</span></p>
                        <button type="button" x-on:click="partager()" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#4B1F5C] px-4 py-4 text-lg font-bold text-white">
                            <i class="bi bi-geo-alt-fill"></i> Partager ma position</button>
                        <p class="text-xs text-gray-500">Votre position est visible seulement par votre chauffeur, pendant la course. Le partage s'arrête quand vous fermez cette page.</p>
                    </div>
                </template>
                <template x-if="partage">
                    <div class="flex items-center gap-3">
                        <span class="relative flex size-3"><span class="absolute inline-flex size-full animate-ping rounded-full bg-blue-500 opacity-75"></span><span class="relative inline-flex size-3 rounded-full bg-blue-600"></span></span>
                        <p class="flex-1 text-sm font-semibold text-blue-800">Votre chauffeur voit votre position. Gardez cette page ouverte.</p>
                        <button type="button" x-on:click="arreter()" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700">Arrêter</button>
                    </div>
                </template>
                <p x-show="erreur" x-cloak class="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-800" role="alert" x-text="erreur"></p>
            </section>
        </div>
    @endif
</div>
