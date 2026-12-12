@php
    use App\Services\Messages\EnvoiFichiers;
    $jour = null;
@endphp
<div class="space-y-6">
    @include('livewire.client.partials.choix-contrat', ['titre' => 'Messagerie', 'icone' => 'bi-chat-heart'])
    {{-- Discussion avec Queen Park --}}
    <section class="qp-carte p-6" id="discussion">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-chat-heart me-1"></i> Écrire à Queen Park</h2>
        <p class="mt-1 text-sm text-gray-500">Une question, une demande pour le jour J ? Écrivez-nous, avec photos ou vidéos si besoin. Nous vous répondons ici.</p>

        <div wire:poll.30s.visible class="mt-4 max-h-[60vh] overflow-y-auto rounded-2xl border border-qp-100 bg-qp-50/60 p-3" x-data x-init="$el.scrollTop = $el.scrollHeight" x-on:discussion-envoyee.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)">
            @forelse ($this->discussion as $m)
                @php
                    $nous = $m->auteur === 'admin';
                    $j = $m->date_message?->format('d/m/Y');
                @endphp
                @if ($j !== $jour)
                    @php $jour = $j; @endphp
                    <div class="my-3 text-center"><span class="rounded-full bg-surface px-3 py-0.5 text-xs text-gray-500 shadow-sm">{{ $j }}</span></div>
                @endif
                <div wire:key="msg-{{ $m->id }}" class="my-1.5 flex {{ $nous ? 'justify-start' : 'justify-end' }}">
                    <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm {{ $nous ? 'rounded-tl-sm bg-surface' : 'rounded-tr-sm bg-qp-100' }}">
                        @if ($nous)<p class="mb-0.5 text-xs font-bold text-qp-700">Queen Park</p>@elseif ($m->auteur_nom)<p class="mb-0.5 text-xs font-bold text-qp-700">Votre demande, notée par Queen Park</p>@endif
                        @if (trim((string) $m->message) !== '')<p class="break-words whitespace-pre-wrap">{{ $m->message }}</p>@endif
                        @if ($m->fichiers->isNotEmpty())
                            <div class="mt-1.5 flex flex-wrap gap-2">
                                @foreach ($m->fichiers as $f)
                                    @php $url = route('client.fichier', $f); @endphp
                                    @if ($f->type === 'video')
                                        <video src="{{ $url }}" controls preload="metadata" playsinline class="h-32 w-44 rounded-lg bg-black"></video>
                                    @elseif ($f->apercu)
                                        <a href="{{ $url }}" target="_blank"><img src="{{ $url }}?apercu=1" alt="Photo envoyée" loading="lazy" class="h-32 w-44 rounded-lg object-cover"></a>
                                    @else
                                        <a href="{{ $url }}" target="_blank" class="flex h-32 w-44 items-center justify-center rounded-lg bg-surface text-3xl text-qp-400"><i class="bi bi-image"></i></a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        <p class="mt-1 text-right text-[11px] text-gray-500">{{ $m->date_message?->format('H:i') }}</p>
                    </div>
                </div>
                @if ($m->reponse)
                    <div wire:key="rep-{{ $m->id }}" class="my-1.5 flex justify-start">
                        <div class="max-w-[85%] rounded-2xl rounded-tl-sm bg-surface px-3.5 py-2 text-sm shadow-sm">
                            <p class="mb-0.5 text-xs font-bold text-qp-700">Queen Park</p>
                            <p class="break-words whitespace-pre-wrap">{{ $m->reponse }}</p>
                            <p class="mt-1 text-right text-[11px] text-gray-500">{{ $m->date_reponse?->format('d/m H:i') }}</p>
                        </div>
                    </div>
                @endif
            @empty
                <p class="py-8 text-center text-gray-500"><i class="bi bi-chat-square-text mb-2 block text-3xl text-gray-300"></i>Pas encore de message. Écrivez-nous ci-dessous.</p>
            @endforelse
        </div>

        <form wire:ignore x-data="envoiFichiers({ url: '{{ route('client.televerser') }}', max: {{ EnvoiFichiers::MAX_FICHIERS }} })" x-on:submit.prevent="envoyer()" class="mt-4 space-y-3">
            <label for="texte-message" class="sr-only">Votre message</label>
            <textarea id="texte-message" x-model="texte" rows="3" maxlength="{{ \App\Services\Messages\MessagesClientsService::LONGUEUR_MAX }}" placeholder="Votre message…" class="qp-champ w-full" x-bind:disabled="envoi"></textarea>

            <template x-if="fichiers.length">
                <ul class="flex flex-wrap gap-2">
                    <template x-for="(f, i) in fichiers" :key="i">
                        <li class="relative w-28 rounded-lg border border-gray-200 bg-surface p-1 text-xs">
                            <img x-show="f.apercu" :src="f.apercu" alt="" class="h-20 w-full rounded object-cover">
                            <div x-show="!f.apercu" class="flex h-20 items-center justify-center rounded bg-qp-50 text-2xl text-qp-400"><i class="bi" :class="f.video ? 'bi-film' : 'bi-image'"></i></div>
                            <p class="mt-1 truncate" x-text="f.nom"></p>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full bg-marque-700 transition-all" :style="`width: ${f.progression}%`"></div></div>
                            <p x-show="f.erreur" class="mt-1 text-red-700" x-text="f.erreur"></p>
                            <button type="button" x-show="!envoi" x-on:click="retirer(i)" class="absolute -right-2 -top-2 flex size-6 items-center justify-center rounded-full bg-marque-900 text-white" :aria-label="`Retirer ${f.nom}`"><i class="bi bi-x"></i></button>
                        </li>
                    </template>
                </ul>
            </template>

            <p x-show="erreur" x-cloak x-text="erreur" class="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-800" role="alert"></p>

            <div class="flex flex-wrap items-center gap-2">
                <label class="qp-bouton-clair cursor-pointer" x-bind:class="envoi && 'pointer-events-none opacity-50'">
                    <i class="bi bi-paperclip"></i> Photos / vidéos
                    <input type="file" multiple accept="{{ collect(EnvoiFichiers::EXTENSIONS)->keys()->map(fn ($e) => '.'.$e)->push('image/*', 'video/*')->implode(',') }}" class="sr-only" x-on:change="choisir($event.target.files); $event.target.value = ''">
                </label>
                <span class="text-xs text-gray-500">Photos 50 Mo, vidéos 3 min max · même qualité</span>
                <button type="submit" class="qp-bouton ms-auto" x-bind:disabled="envoi">
                    <span x-show="!envoi"><i class="bi bi-send"></i> Envoyer</span>
                    <span x-show="envoi" x-cloak><i class="bi bi-hourglass-split"></i> Envoi…</span>
                </button>
            </div>
        </form>
    </section>

</div>
