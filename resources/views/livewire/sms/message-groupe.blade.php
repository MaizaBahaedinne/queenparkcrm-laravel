@php
    use App\Services\WhatsApp\Diffusion;
    $k = $this->calcul;
    $dispo = $this->anneesDisponibles;
@endphp
<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-3">
        {{-- 1. Destinataires --}}
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><span class="me-1 inline-flex size-6 items-center justify-center rounded-full bg-marque-800 text-xs text-white">1</span> À qui ?</h2>
            <p class="mb-3 text-sm text-gray-500">Les clients des contrats de salle, selon l'année de la fête. Un seul SMS par numéro.</p>
            <div class="flex flex-wrap gap-2">
                @forelse ($dispo as $annee => $n)
                    <label wire:key="annee-{{ $annee }}" class="flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-sm font-semibold has-[:checked]:border-marque-700 has-[:checked]:bg-marque-50 has-[:checked]:text-marque-900 border-gray-200">
                        <input type="checkbox" wire:model.live="annees" value="{{ $annee }}" class="rounded text-marque-700">
                        {{ $annee }} <span class="font-normal text-gray-500">· {{ $n }} contrat{{ $n > 1 ? 's' : '' }}</span>
                    </label>
                @empty
                    <p class="text-sm text-gray-500">Aucun contrat de salle à venir.</p>
                @endforelse
            </div>
            @error('annees') <p class="qp-erreur mt-2">{{ $message }}</p> @enderror
            <label class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model.live="avecPre" class="rounded text-marque-700"> Ajouter les pré-réservations encore valables
            </label>
            @if ($annees)
                <p class="mt-3 rounded-lg bg-qp-50 px-3 py-2 text-sm text-qp-900">
                    <i class="bi bi-people-fill"></i> <b>{{ $k['valides'] }}</b> client{{ $k['valides'] > 1 ? 's' : '' }} recevr{{ $k['valides'] > 1 ? 'ont' : 'a' }} le SMS
                    @if ($k['manquants'])<span class="text-amber-800"> · {{ $k['manquants'] }} sans numéro valide</span>@endif
                </p>
            @endif
        </section>

        {{-- 2. Message --}}
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><span class="me-1 inline-flex size-6 items-center justify-center rounded-full bg-marque-800 text-xs text-white">2</span> Le message</h2>
            <p class="mb-3 text-sm text-gray-500">En arabe ou en français. Ces mots sont remplacés pour chaque client :</p>
            <div class="mb-2 flex flex-wrap gap-2" x-data>
                @foreach (Diffusion::VARIABLES as $var => [$libelle])
                    <button type="button" class="rounded-full border border-qp-200 px-2.5 py-1 font-mono text-xs text-qp-800 hover:bg-qp-50" title="{{ $libelle }}"
                        x-on:click="const z = document.getElementById('message-groupe'); const p = z.selectionStart ?? z.value.length; z.value = z.value.slice(0, p) + '{{ '{'.$var.'}' }}' + z.value.slice(z.selectionEnd ?? p); z.dispatchEvent(new Event('input')); z.focus()">{{ '{'.$var.'}' }} <span class="font-sans text-gray-500">{{ $libelle }}</span></button>
                @endforeach
            </div>
            <textarea id="message-groupe" wire:model.live.debounce.400ms="message" rows="6" dir="auto" maxlength="1000" class="qp-champ text-base leading-relaxed" placeholder="اكتب رسالتك هنا…"></textarea>
            @error('message') <p class="qp-erreur">{{ $message }}</p> @enderror
            @if ($k['caracteres'])
                <p class="mt-2 text-xs text-gray-600">
                    {{ $k['caracteres'] }} caractères ·
                    <b>{{ $k['parts'] }} SMS par client</b>
                    @if ($k['unicode'])<span class="text-amber-800"> · en arabe (ou avec accents spéciaux), un SMS fait 70 caractères au lieu de 160</span>@endif
                </p>
            @endif
        </section>
    </div>

    {{-- 3. Aperçu et envoi --}}
    <div class="space-y-6 lg:col-span-2">
        <section class="qp-carte p-5">
            <h2 class="font-semibold text-qp-900"><span class="me-1 inline-flex size-6 items-center justify-center rounded-full bg-marque-800 text-xs text-white">3</span> Aperçu et envoi</h2>
            <div class="mt-3 rounded-2xl bg-gray-100 p-4">
                <p class="mb-1 text-[11px] font-semibold text-gray-500">{{ \App\Services\WhatsApp\Sms::reglages()['expediteur'] ?: 'Queen Park' }} · SMS</p>
                @if ($k['apercu'] !== '')
                    <p dir="auto" class="rounded-2xl rounded-ss-sm bg-white px-3 py-2 text-sm whitespace-pre-line text-gray-900 shadow-sm">{{ $k['apercu'] }}</p>
                @else
                    <p class="text-sm text-gray-500">Choisissez les années et écrivez le message : l'aperçu montre le SMS d'un vrai client.</p>
                @endif
            </div>
            @if ($k['valides'] && $k['apercu'] !== '')
                <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-lg bg-qp-50 p-2"><dt class="text-xs text-gray-500">Clients</dt><dd class="text-lg font-bold text-qp-900">{{ $k['valides'] }}</dd></div>
                    <div class="rounded-lg bg-qp-50 p-2"><dt class="text-xs text-gray-500">SMS au total (pack)</dt><dd class="text-lg font-bold text-qp-900">{{ $k['total'] }}</dd></div>
                </dl>
                @unless ($pret)
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900"><i class="bi bi-exclamation-triangle"></i> Le fournisseur SMS n'est pas connecté : les SMS attendront dans « À envoyer ».</p>
                @endunless
                <button type="button" wire:click="envoyer" wire:loading.attr="disabled" wire:target="envoyer" class="qp-bouton mt-4 w-full justify-center"
                    wire:confirm="Envoyer ce SMS à {{ $k['valides'] }} client(s) ? Cela fait {{ $k['total'] }} SMS de votre pack.{{ $allume ? ' Le canal SMS est allumé : ils partent tout seuls dans les prochaines minutes.' : '' }}">
                    <i class="bi bi-send-fill"></i> Envoyer à {{ $k['valides'] }} client{{ $k['valides'] > 1 ? 's' : '' }}
                </button>
            @endif
        </section>

        @if ($historique->isNotEmpty())
            <section class="qp-carte p-5">
                <h2 class="mb-2 font-semibold text-qp-900"><i class="bi bi-clock-history"></i> Envois précédents</h2>
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($historique as $h)
                        <li wire:key="diff-{{ $h->id }}" class="py-2">
                            <p class="flex justify-between gap-2 text-xs text-gray-500"><span>{{ \Illuminate\Support\Carbon::parse($h->cree_le)->format('d/m/Y H:i') }} · {{ $h->cree_par }}</span><span>{{ $h->cible }}</span></p>
                            <p dir="auto" class="line-clamp-2 text-gray-800">{{ $h->message }}</p>
                            <p class="mt-0.5 text-xs"><span class="text-emerald-700">{{ $h->envoyes }} envoyé(s)</span> · <span class="text-amber-700">{{ $h->attente }} en attente</span>@if ($h->manquants) · <span class="text-red-700">{{ $h->manquants }} sans numéro</span>@endif</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
