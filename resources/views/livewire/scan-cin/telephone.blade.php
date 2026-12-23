<div class="mx-auto flex min-h-screen max-w-lg flex-col px-4 pb-8 pt-5">
    <header class="mb-4 flex items-center gap-3">
        <img src="{{ asset('images/q-couronne.png') }}" alt="" class="h-9 w-auto">
        <div>
            <p class="text-xs uppercase tracking-widest text-[#C3A477]">Queen Park</p>
            <h1 class="text-lg font-semibold leading-tight">Scan de la pièce d'identité</h1>
        </div>
    </header>

    @if (! $valide)
        <div class="mt-10 rounded-2xl bg-white/10 p-6 text-center">
            <i class="bi bi-qr-code text-4xl text-[#C3A477]"></i>
            <p class="mt-3 font-semibold">Ce lien n'est plus valable.</p>
            <p class="mt-1 text-sm text-white/70">Il a expiré ou a déjà servi. Sur le PC, cliquez de nouveau sur « Scanner avec le téléphone » pour avoir un nouveau QR code.</p>
        </div>
    @elseif ($envoye)
        <div class="mt-10 rounded-2xl bg-emerald-600/20 p-6 text-center ring-1 ring-emerald-400/40">
            <i class="bi bi-check-circle-fill text-5xl text-emerald-300"></i>
            <p class="mt-3 text-lg font-semibold">Envoyé au PC</p>
            <p class="mt-1 text-sm text-white/75">Les informations sont dans le formulaire du contrat. Vous pouvez fermer cette page.</p>
        </div>
    @else
        <div x-data="scanCin(@js($ocr))" class="flex flex-1 flex-col" wire:ignore>
            {{-- Étapes --}}
            <ol class="mb-3 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                <li :class="etape === 'recto' ? 'bg-[#C3A477] text-[#211527]' : (recto ? 'bg-white/20' : 'bg-white/10 text-white/60')" class="rounded-full px-2 py-1.5">1. Recto</li>
                <li :class="etape === 'verso' ? 'bg-[#C3A477] text-[#211527]' : (verso ? 'bg-white/20' : 'bg-white/10 text-white/60')" class="rounded-full px-2 py-1.5">2. Verso</li>
                <li :class="['verif', 'envoi'].includes(etape) ? 'bg-[#C3A477] text-[#211527]' : 'bg-white/10 text-white/60'" class="rounded-full px-2 py-1.5">3. Vérifier</li>
            </ol>

            <template x-if="erreur">
                <p class="mb-3 rounded-xl bg-red-500/20 p-3 text-sm text-red-100 ring-1 ring-red-400/40" x-text="erreur"></p>
            </template>

            {{-- Caméra en direct --}}
            <div x-show="['recto', 'verso'].includes(etape)" class="flex flex-col">
                <div class="relative w-full overflow-hidden rounded-2xl bg-black" :style="guide.aspect ? `aspect-ratio: ${guide.aspect}` : 'aspect-ratio: 3 / 4'">
                    <video x-ref="video" playsinline muted autoplay class="absolute inset-0 size-full"></video>
                    <div class="absolute rounded-xl border-2 border-[#C3A477] shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] transition-colors"
                         :class="occupe ? 'border-emerald-300' : 'border-[#C3A477]'"
                         :style="`left:${guide.left};top:${guide.top};width:${guide.width};height:${guide.height}`">
                        <span class="absolute -top-7 left-0 right-0 text-center text-xs font-semibold text-white drop-shadow"
                              x-text="etape === 'recto' ? 'Recto : la face avec la photo' : 'Verso : la face avec l\'adresse'"></span>
                    </div>
                </div>
                <p class="mt-3 min-h-10 text-center text-sm text-white/85" aria-live="polite">
                    <i class="bi bi-camera-video me-1 text-[#C3A477]"></i><span x-text="message || 'Placez la pièce dans le cadre, bien à plat et éclairée'"></span>
                </p>
                <div class="mt-2 grid gap-2">
                    <button type="button" x-on:click="prendre()" class="min-h-12 rounded-xl bg-[#C3A477] px-4 font-semibold text-[#211527]">
                        <i class="bi bi-camera"></i> Prendre maintenant
                    </button>
                    <button type="button" x-show="etape === 'verso'" x-on:click="passerVerso()" class="min-h-11 rounded-xl px-4 text-sm text-white/75 underline">Passer le verso</button>
                </div>
                <p class="mt-4 text-center text-xs text-white/50"><i class="bi bi-shield-lock"></i> La pièce est lue sur ce téléphone : aucune photo n'est envoyée ni enregistrée.</p>
            </div>

            {{-- Vérification avant envoi --}}
            <div x-show="etape === 'envoye'" x-cloak class="mt-6 rounded-2xl bg-emerald-600/20 p-6 text-center ring-1 ring-emerald-400/40">
                <i class="bi bi-check-circle-fill text-5xl text-emerald-300"></i>
                <p class="mt-3 text-lg font-semibold">Envoyé au PC</p>
                <p class="mt-1 text-sm text-white/75">Les informations sont dans le formulaire du contrat. Vous pouvez fermer cette page.</p>
            </div>
            <p x-show="etape === 'expire'" x-cloak class="mt-6 rounded-2xl bg-white/10 p-6 text-center text-sm">Ce lien n'est plus valable : ouvrez un nouveau QR code sur le PC.</p>

            <form x-show="['verif', 'envoi'].includes(etape)" x-on:submit.prevent="envoyer()" class="space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="[cote, img] in [['recto', recto], ['verso', verso]]" :key="cote">
                        <div class="overflow-hidden rounded-xl bg-white/10">
                            <img x-show="img" :src="img" alt="" class="aspect-[1.586] w-full object-cover">
                            <div x-show="!img" class="flex aspect-[1.586] items-center justify-center text-xs text-white/50">Pas de photo</div>
                            <button type="button" x-on:click="refaire(cote)" class="w-full py-2 text-xs font-semibold text-[#C3A477]">
                                <i class="bi bi-arrow-repeat"></i> Refaire le <span x-text="cote"></span>
                            </button>
                        </div>
                    </template>
                </div>
                <p class="text-sm text-white/75">Le nom et l'adresse sont transcrits de l'arabe en lettres latines : vérifiez l'orthographe (celle du client), puis envoyez au PC.</p>
                @foreach (['cin' => ['CIN', 'numeric'], 'nom_client' => ['Nom', 'text'], 'prenom_client' => ['Prénom', 'text'], 'adresse' => ['Adresse', 'text']] as $champ => [$libelle, $mode])
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-white/60">{{ $libelle }}</span>
                        <input x-model="champs.{{ $champ }}" type="text" inputmode="{{ $mode }}" autocomplete="off"
                               class="min-h-11 w-full rounded-xl border-0 bg-white px-3 text-base text-gray-900">
                        @if ($champ !== 'cin')
                            <span x-show="arabe.{{ $champ }}" class="mt-1 block text-xs text-white/60">Sur la carte : <bdi dir="rtl" class="font-medium text-white/85" x-text="arabe.{{ $champ }}"></bdi></span>
                        @endif
                    </label>
                @endforeach
                <div class="grid grid-cols-2 gap-3">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-white/60">Wilaya</span>
                        <select x-model="champs.wilaya" class="min-h-11 w-full rounded-xl border-0 bg-white px-3 text-base text-gray-900">
                            <option value="">—</option>
                            @foreach ($wilayas as $w)<option>{{ $w }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-white/60">Délivrée le</span>
                        <input x-model="champs.date_delivrance" type="date" max="{{ today()->toDateString() }}" class="min-h-11 w-full rounded-xl border-0 bg-white px-3 text-base text-gray-900">
                    </label>
                </div>
                <button type="submit" :disabled="etape === 'envoi'" class="min-h-12 w-full rounded-xl bg-emerald-500 px-4 font-semibold text-white disabled:opacity-60">
                    <span x-show="etape !== 'envoi'"><i class="bi bi-send"></i> Envoyer au PC</span>
                    <span x-show="etape === 'envoi'">Envoi…</span>
                </button>
            </form>
        </div>
    @endif
</div>
