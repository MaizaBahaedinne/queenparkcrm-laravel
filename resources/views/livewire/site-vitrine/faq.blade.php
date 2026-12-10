@php $langues = \App\Livewire\SiteVitrine\Page::LANGUES; @endphp
<div class="space-y-5">
    @if (session('succes'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-gray-500"><i class="bi bi-info-circle"></i>
            Les réponses s'affichent sur la page <a href="{{ route('vitrine.faq', ['langue' => 'fr']) }}" target="_blank" rel="noopener" class="font-semibold text-qp-700 hover:underline">Questions fréquentes</a> du site.
            Google et les moteurs IA (ChatGPT, Gemini, Perplexity) les reprennent souvent mot pour mot : écrivez des réponses courtes, précises et vraies.
            Le français est obligatoire ; il sert aussi si une traduction manque.</p>
        @if ($edition === null)
            <button type="button" wire:click="nouvelle" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter une question</button>
        @endif
    </div>

    @if ($edition !== null)
        <form wire:submit="enregistrer" class="qp-carte border-t-4 border-t-qp-600 p-5" wire:key="faq-form-{{ $edition }}">
            <div class="mb-4 flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-qp-900">{{ $edition === 0 ? 'Nouvelle question' : 'Modifier la question' }}</h2>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700"><input type="checkbox" wire:model="form.visible" class="rounded text-qp-700"> Visible sur le site</label>
            </div>
            <div class="grid gap-4 xl:grid-cols-3">
                @foreach ($langues as $l => $nomLangue)
                    <fieldset class="rounded-xl border border-gray-200 p-4" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                        <legend class="px-1 text-sm font-bold text-qp-800" dir="ltr">{{ $nomLangue }} @if ($l === 'fr')<span class="font-normal text-red-500">*</span>@endif</legend>
                        <label for="faq-q-{{ $l }}" class="qp-label">Question</label>
                        <input id="faq-q-{{ $l }}" type="text" wire:model="form.question_{{ $l }}" maxlength="255" class="qp-champ">
                        @error('form.question_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        <label for="faq-r-{{ $l }}" class="qp-label mt-3">Réponse</label>
                        <textarea id="faq-r-{{ $l }}" wire:model="form.reponse_{{ $l }}" rows="5" maxlength="3000" class="qp-champ"></textarea>
                        @error('form.reponse_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer</button>
            </div>
        </form>
    @endif

    @if ($questions->isNotEmpty())
        <ol class="qp-carte divide-y divide-gray-100">
            @foreach ($questions as $q)
                <li class="flex items-start gap-3 p-4 {{ $q->visible ? '' : 'bg-gray-50' }}" wire:key="faq-{{ $q->id }}">
                    <span class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full bg-qp-50 text-xs font-bold text-qp-700 tabular-nums">{{ $loop->iteration }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold {{ $q->visible ? 'text-gray-900' : 'text-gray-500' }}">{{ $q->question_fr }}</p>
                        <p class="mt-0.5 line-clamp-2 text-sm text-gray-500">{{ $q->reponse_fr }}</p>
                        <p class="mt-1.5 flex flex-wrap gap-1.5 text-[0.7rem] font-semibold">
                            @foreach (['ar' => 'AR', 'en' => 'EN'] as $l => $code)
                                @if ($q->{'question_'.$l} && $q->{'reponse_'.$l})
                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-emerald-700"><i class="bi bi-check2"></i> {{ $code }}</span>
                                @else
                                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-amber-700" title="Traduction manquante : le français s'affiche">{{ $code }} à traduire</span>
                                @endif
                            @endforeach
                            @unless ($q->visible)<span class="rounded bg-gray-200 px-1.5 py-0.5 text-gray-600"><i class="bi bi-eye-slash"></i> Masquée</span>@endunless
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-0.5">
                        <button type="button" wire:click="deplacer({{ $q->id }}, -1)" class="qp-bouton-icone" @disabled($loop->first) aria-label="Monter"><i class="bi bi-arrow-up"></i></button>
                        <button type="button" wire:click="deplacer({{ $q->id }}, 1)" class="qp-bouton-icone" @disabled($loop->last) aria-label="Descendre"><i class="bi bi-arrow-down"></i></button>
                        <button type="button" wire:click="basculer({{ $q->id }})" class="qp-bouton-icone {{ $q->visible ? 'text-emerald-600' : 'text-gray-400' }}" title="{{ $q->visible ? 'Visible : cliquer pour masquer' : 'Masquée : cliquer pour afficher' }}"><i class="bi {{ $q->visible ? 'bi-eye-fill' : 'bi-eye-slash' }}"></i></button>
                        <button type="button" wire:click="modifier({{ $q->id }})" class="qp-bouton-icone text-qp-700" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                        <button type="button" wire:click="supprimer({{ $q->id }})" wire:confirm="Supprimer cette question ?" class="qp-bouton-icone text-red-600" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                    </div>
                </li>
            @endforeach
        </ol>
    @elseif ($edition === null)
        <div class="qp-carte p-8 text-center text-gray-500"><i class="bi bi-question-circle mb-2 block text-3xl text-qp-300"></i> Aucune question pour l'instant. La page FAQ n'apparaît sur le site qu'à partir de la première question.</div>
    @endif

    @if ($suggestions && $edition === null)
        <div class="qp-carte p-5">
            <h2 class="mb-1 font-bold text-qp-900"><i class="bi bi-lightbulb text-amber-500"></i> Questions que posent souvent les futurs mariés</h2>
            <p class="mb-3 text-sm text-gray-500">Cliquez pour la préparer : il ne reste qu'à écrire la réponse.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($suggestions as $s)
                    <button type="button" wire:click="nouvelle(@js($s))" class="rounded-full border border-qp-100 bg-qp-50 px-3 py-1.5 text-sm text-qp-800 transition hover:border-qp-300 hover:bg-white"><i class="bi bi-plus"></i> {{ $s }}</button>
                @endforeach
            </div>
        </div>
    @endif
</div>
