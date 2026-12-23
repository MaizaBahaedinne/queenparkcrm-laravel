@php
    use App\Support\LienReservation;
    $nomClient = $r->noms_maries ?: $r->nom_complet;
    $nonLus = $messages->where('auteur', 'client')->where('lu', false)->count();
    $jour = null;
    $tousServices = \App\Models\MessageClient::SERVICES;
    $parDefaut = [array_key_first($servicesContrat)];
    $puce = 'inline-flex cursor-pointer items-center gap-1 rounded-full border border-gray-300 bg-surface px-2 py-0.5 font-semibold text-gray-700 transition has-checked:border-marque-700 has-checked:bg-marque-700 has-checked:text-white has-focus-visible:ring-2 has-focus-visible:ring-qp-300';
@endphp
<div wire:poll.20s="rafraichir">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('messages') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Discussions</a>
        <a href="{{ LienReservation::fiche($r->type_service, $r->id) }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-file-earmark-text"></i> Voir le contrat</a>
    </div>

    <header class="mb-4 rounded-2xl bg-marque-800 px-6 py-5 text-white shadow-sm">
        <p class="text-sm tracking-widest text-white/70 uppercase">{{ LienReservation::numero($r->type_service, $r->numero, $r->id) }}{{ $r->salle ? ' · '.$r->salle->nom : '' }}</p>
        <h1 class="mt-1 text-2xl font-bold"><i class="bi bi-chat-heart"></i> {{ $nomClient }}</h1>
        <p class="mt-1 text-sm text-white/80"><i class="bi bi-calendar-heart"></i> {{ $r->date_reservation?->format('d/m/Y') }}
            @if ($r->estAnnulee())<span class="ms-2 rounded bg-red-600 px-2 py-0.5 text-xs font-semibold">Annulé</span>@endif</p>
    </header>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    @if ($nonLus)
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">
            <span><i class="bi bi-envelope-exclamation"></i> {{ $nonLus }} message{{ $nonLus > 1 ? 's' : '' }} du client à traiter. Répondre les marque comme traités.</span>
            <button type="button" wire:click="traiter" class="rounded-lg border border-amber-300 bg-surface px-3 py-1 text-xs font-semibold hover:bg-amber-100"><i class="bi bi-check2-all"></i> Pas besoin de répondre</button>
        </div>
    @endif

    <div class="rounded-2xl border border-qp-100 bg-qp-50/60 p-4" id="fil-discussion" x-data x-init="$el.scrollTop = $el.scrollHeight" x-on:discussion-envoyee.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)" style="max-height: 65vh; overflow-y: auto">
        @forelse ($messages as $m)
            @php
                $nous = $m->auteur === 'admin';
                $j = $m->date_message?->format('d/m/Y');
            @endphp
            @if ($j !== $jour)
                @php $jour = $j; @endphp
                <div class="my-3 text-center"><span class="rounded-full bg-surface px-3 py-0.5 text-xs text-gray-500 shadow-sm">{{ $j }}</span></div>
            @endif
            <div wire:key="msg-{{ $m->id }}" class="my-1.5 flex {{ $nous ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[80%] rounded-2xl px-3.5 py-2 text-sm shadow-sm {{ $nous ? 'rounded-tr-sm bg-qp-100 text-gray-900' : 'rounded-tl-sm bg-surface text-gray-900' }} {{ $m->important ? 'ring-2 '.($m->date_regle ? 'ring-emerald-500' : 'ring-red-500') : '' }}">
                    @if ($nous)
                        <p class="mb-0.5 text-xs font-bold text-qp-700">Queen Park{{ $m->auteur_nom ? ' · '.$m->auteur_nom : '' }}</p>
                    @elseif ($m->auteur_nom)
                        <p class="mb-0.5 text-xs font-bold text-qp-700"><i class="bi bi-journal-text"></i> Demande du client, notée par {{ $m->auteur_nom }}</p>
                    @endif
                    @if ($m->important)
                        <p class="mb-1 text-xs font-bold {{ $m->date_regle ? 'text-emerald-700' : 'text-red-700' }}"><i class="bi bi-pin-angle-fill"></i>
                            {{ $m->date_regle ? 'Fait par '.$m->regle_par.' · '.$m->date_regle->format('d/m H:i') : "Important — rappel le jour de l'événement" }}{{ $m->note_rappel ? ' :' : '' }}
                            @if ($m->note_rappel)<b>{{ $m->note_rappel }}</b>@endif</p>
                        <p class="mb-1 flex flex-wrap gap-1" aria-label="Services concernés">
                            @foreach ($m->listeServices() as $sv)
                                <span class="inline-flex items-center gap-1 rounded-full bg-marque-50 px-2 py-0.5 text-[11px] font-semibold text-marque-800"><i class="bi {{ $tousServices[$sv][1] }}"></i> {{ $tousServices[$sv][0] }}</span>
                            @endforeach
                        </p>
                    @endif
                    @if (trim((string) $m->message) !== '')<p class="break-words whitespace-pre-wrap">{{ $m->message }}</p>@endif

                    @if ($m->fichiers->isNotEmpty())
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            @foreach ($m->fichiers as $f)
                                @php $url = route('messages.fichier', $f); @endphp
                                <div class="w-44">
                                    @if ($f->type === 'video')
                                        <video src="{{ $url }}" controls preload="metadata" playsinline class="h-32 w-44 rounded-lg bg-black"></video>
                                    @elseif ($f->apercu)
                                        <a href="{{ $url }}" target="_blank" title="Voir en grand"><img src="{{ $url }}?apercu=1" alt="Photo envoyée par le client" loading="lazy" class="h-32 w-44 rounded-lg object-cover"></a>
                                    @else
                                        <a href="{{ $url }}" target="_blank" class="flex h-32 w-44 items-center justify-center rounded-lg bg-qp-50 text-3xl text-qp-400" title="{{ $f->nom_original }}"><i class="bi bi-image"></i></a>
                                    @endif
                                    <a href="{{ $url }}?dl=1" class="mt-1 block rounded bg-qp-50 px-1.5 py-0.5 text-center text-xs font-semibold text-qp-800 hover:bg-qp-100" title="Télécharger l'original (même qualité)">
                                        <i class="bi bi-download"></i> {{ $f->tailleLisible() }}{{ $f->type === 'video' && $f->dureeLisible() ? ' · '.$f->dureeLisible() : '' }}</a>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-1 flex flex-wrap items-center justify-end gap-x-2 gap-y-1 text-[11px] text-gray-500">
                        <span>{{ $m->date_message?->format('d/m H:i') }}</span>
                        @if ($nous)
                            @if ($m->date_vu_client)<span class="text-emerald-700"><i class="bi bi-check2-all"></i> Vu par le client {{ $m->date_vu_client->format('d/m H:i') }}</span>@else<span><i class="bi bi-check2"></i> Envoyé</span>@endif
                        @else
                            @if ($m->vu_par)<span class="text-emerald-700" title="{{ $m->date_vu?->format('d/m/Y H:i') }}"><i class="bi bi-check2-all"></i> Vu par {{ $m->vu_par }}</span>@endif
                            @if ($m->important && ! $m->date_regle)
                                <button type="button" wire:click="regler({{ $m->id }})" class="rounded-full bg-emerald-600 px-2 py-0.5 font-semibold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
                            @endif
                            @if ($m->important)
                                <button type="button" wire:click="important({{ $m->id }}, false, null)" class="rounded-full border border-red-300 bg-surface px-2 py-0.5 font-semibold text-red-700 hover:bg-red-50" title="Retirer « important »"><i class="bi bi-pin-angle-fill"></i> Retirer</button>
                            @else
                                <span x-data="{ ouvert: false, note: '', services: @js($parDefaut) }" class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <button type="button" x-show="!ouvert" x-on:click="ouvert = true; $nextTick(() => $refs.note.focus())" class="rounded-full border border-red-300 bg-surface px-2 py-0.5 font-semibold text-red-700 hover:bg-red-50" title="Rappel le jour de l'événement"><i class="bi bi-pin-angle"></i> Important</button>
                                    <span x-show="ouvert" x-cloak class="inline-flex flex-wrap items-center justify-end gap-1">
                                        <span class="inline-flex flex-wrap gap-1" role="group" aria-label="Pour quels services">
                                            @foreach ($servicesContrat as $cle => [$libelle, $icone])
                                                <label class="{{ $puce }}"><input type="checkbox" value="{{ $cle }}" x-model="services" class="sr-only"><i class="bi {{ $icone }}"></i> {{ $libelle }}</label>
                                            @endforeach
                                        </span>
                                        <input x-ref="note" x-model="note" maxlength="255" placeholder="Note pour le jour J (facultatif)" aria-label="Note pour le jour de l'événement" class="w-48 rounded border border-gray-300 px-1.5 py-0.5 text-xs" x-on:keydown.enter.prevent="services.length && ($wire.important({{ $m->id }}, true, note, services), ouvert = false)" x-on:keydown.escape="ouvert = false">
                                        <button type="button" x-on:click="$wire.important({{ $m->id }}, true, note, services); ouvert = false" x-bind:disabled="! services.length" class="rounded-full bg-red-600 px-2 py-0.5 font-semibold text-white disabled:opacity-40">OK</button>
                                    </span>
                                </span>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
            @if ($m->reponse)
                {{-- Ancienne réponse (avant la discussion) : montrée comme un message de Queen Park --}}
                <div wire:key="rep-{{ $m->id }}" class="my-1.5 flex justify-end">
                    <div class="max-w-[80%] rounded-2xl rounded-tr-sm bg-qp-100 px-3.5 py-2 text-sm shadow-sm">
                        <p class="mb-0.5 text-xs font-bold text-qp-700">Queen Park{{ $m->repondu_par ? ' · '.$m->repondu_par : '' }}</p>
                        <p class="break-words whitespace-pre-wrap">{{ $m->reponse }}</p>
                        <p class="mt-1 text-right text-[11px] text-gray-500">{{ $m->date_reponse?->format('d/m H:i') }}</p>
                    </div>
                </div>
            @endif
        @empty
            <div class="py-10 text-center text-gray-500"><i class="bi bi-chat-square-text mb-2 block text-3xl text-gray-300"></i>Aucun message pour l'instant. Écrivez au client ci-dessous.</div>
        @endforelse
    </div>

    <form wire:submit="envoyer" class="qp-carte mt-4 p-4">
        <div class="mb-2 flex flex-wrap gap-2" role="radiogroup" aria-label="Type de message">
            @foreach (['ecrire' => ['Écrire au client', 'bi-send', 'Il le verra dans son espace client.'], 'demande' => ['Noter une demande du client', 'bi-journal-text', "Demande dite au bureau ou au téléphone : rappelée le jour de l'événement."]] as $cle => [$libelle, $icone, $aide])
                <label class="cursor-pointer rounded-full border px-3 py-1 text-xs font-semibold transition has-focus-visible:ring-2 has-focus-visible:ring-qp-300 {{ $mode === $cle ? 'border-marque-800 bg-marque-800 text-white' : 'border-gray-300 bg-surface text-gray-700 hover:border-qp-400' }}" title="{{ $aide }}">
                    <input type="radio" wire:model.live="mode" value="{{ $cle }}" class="sr-only"> <i class="bi {{ $icone }}"></i> {{ $libelle }}
                </label>
            @endforeach
        </div>
        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label for="f-texte" class="sr-only">{{ $mode === 'demande' ? 'Demande du client' : 'Message au client' }}</label>
                <textarea wire:model="texte" id="f-texte" rows="2" maxlength="{{ \App\Services\Messages\MessagesClientsService::LONGUEUR_MAX }}" required class="qp-champ resize-y"
                    placeholder="{{ $mode === 'demande' ? 'Ce que le client a demandé (ex. : bougies sur les tables)…' : 'Écrire au client… (il le verra dans son espace client)' }}"></textarea>
            </div>
            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="envoyer"><i class="bi {{ $mode === 'demande' ? 'bi-pin-angle-fill' : 'bi-send-fill' }}"></i> {{ $mode === 'demande' ? 'Noter' : 'Envoyer' }}</button>
        </div>
        @if ($mode === 'demande')
            <fieldset class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                <legend class="sr-only">Pour quels services</legend>
                <span class="me-1 font-semibold text-gray-600">À rappeler à :</span>
                @foreach ($servicesContrat as $cle => [$libelle, $icone])
                    <label wire:key="sd-{{ $cle }}" class="{{ $puce }}"><input type="checkbox" value="{{ $cle }}" wire:model="servicesDemande" class="sr-only"><i class="bi {{ $icone }}"></i> {{ $libelle }}</label>
                @endforeach
            </fieldset>
        @endif
        @error('texte') <p class="qp-erreur">{{ $message }}</p> @enderror
    </form>
</div>
