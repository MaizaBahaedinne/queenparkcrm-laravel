@php
    use App\Models\VitrineArticle;
    $langues = \App\Livewire\SiteVitrine\Page::LANGUES;
@endphp
<div class="space-y-5">
    @if (session('succes'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-sm text-gray-500"><i class="bi bi-info-circle"></i>
            Les articles s'affichent sur la page <a href="{{ route('vitrine.blog', ['langue' => 'fr']) }}" target="_blank" rel="noopener" class="font-semibold text-qp-700 hover:underline">Conseils & mariages</a> du site, entrent dans le plan du site pour Google et dans llms.txt.
            Le français est obligatoire. Un article n'apparaît en arabe ou en anglais que si son titre et son texte sont écrits dans cette langue.
            Mieux vaut 1 à 2 articles utiles par mois, relus, que beaucoup d'articles vides.</p>
        @if ($edition === null)
            <button type="button" wire:click="nouveau" class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouvel article</button>
        @endif
    </div>

    @if ($edition !== null)
        <form wire:submit="enregistrer" class="qp-carte border-t-4 border-t-qp-600 p-5" wire:key="blog-form-{{ $edition }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-qp-900">{{ $edition === 0 ? 'Nouvel article' : 'Modifier l\'article' }}</h2>
                <div class="flex flex-wrap items-center gap-4">
                    @if ($ouvert?->estEnLigne())
                        <a href="{{ route('vitrine.article', ['langue' => 'fr', 'slug' => $ouvert->slug]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir sur le site</a>
                    @elseif ($apercu)
                        <a href="{{ $apercu }}" target="_blank" rel="noopener" class="text-sm font-semibold text-qp-700 hover:underline" title="Lien valable 7 jours, à partager pour relecture"><i class="bi bi-eye"></i> Aperçu (non publié)</a>
                    @endif
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700"><input type="checkbox" wire:model="form.publie" class="rounded text-qp-700"> Publié</label>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label for="b-type" class="qp-label">Type</label>
                    <select id="b-type" wire:model.live="form.type" class="qp-champ">
                        @foreach (VitrineArticle::TYPES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label for="b-slug" class="qp-label">Adresse de la page</label>
                    <div class="flex items-center"><span class="me-1 text-sm whitespace-nowrap text-gray-400">…/blog/</span><input id="b-slug" type="text" wire:model="form.slug" class="qp-champ" dir="ltr" placeholder="Tirée du titre si vide"></div>
                    @error('form.slug')<p class="qp-erreur">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="b-salle" class="qp-label">Salle (facultatif)</label>
                    <select id="b-salle" wire:model="form.id_salle" class="qp-champ">
                        <option value="">—</option>
                        @foreach ($salles as $id => $nom)<option value="{{ $id }}">{{ $nom }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="b-date" class="qp-label">Date de publication</label>
                    <input id="b-date" type="datetime-local" wire:model="form.publie_le" class="qp-champ">
                    @error('form.publie_le')<p class="qp-erreur">{{ $message }}</p>@enderror
                </div>
                <div class="xl:col-span-2">
                    <label for="b-auteur" class="qp-label">Signé par (facultatif)</label>
                    <input id="b-auteur" type="text" wire:model="form.auteur" maxlength="100" class="qp-champ" placeholder="L'équipe Queen Park">
                </div>
            </div>

            {{-- Brouillon par l'IA --}}
            <div class="mt-5 rounded-xl border border-qp-100 bg-qp-50/60 p-4">
                <p class="mb-2 text-sm font-semibold text-qp-900"><i class="bi bi-stars text-amber-500"></i> Brouillon par l'IA</p>
                @if ($ia)
                    <p class="mb-2 text-xs text-gray-600">Écrivez le sujet dans le titre en français et, si vous voulez, quelques notes (pour un mariage réel : prénoms des mariés avec leur accord, salle, ambiance, troupe…). L'IA écrit le titre, le résumé et le texte dans les trois langues. Aucun prix, rien d'inventé : relisez toujours avant de publier.</p>
                    <textarea wire:model="notesIa" rows="2" maxlength="4000" class="qp-champ" placeholder="Notes pour l'IA (facultatif)"></textarea>
                    @error('notesIa')<p class="qp-erreur">{{ $message }}</p>@enderror
                    <button type="button" wire:click="brouillonIa" wire:loading.attr="disabled" wire:target="brouillonIa" class="qp-bouton-clair mt-2 text-sm"
                        @if (trim(($form['contenu_fr'] ?? '')) !== '') wire:confirm="Remplacer les textes actuels par le brouillon de l'IA ?" @endif>
                        <span wire:loading.remove wire:target="brouillonIa"><i class="bi bi-magic"></i> Écrire le brouillon</span>
                        <span wire:loading wire:target="brouillonIa"><i class="bi bi-arrow-repeat inline-block animate-spin"></i> L'IA écrit (environ 1 minute)…</span>
                    </button>
                @else
                    <p class="text-xs text-gray-600">Ajoutez la clé Claude dans « Connexion Facebook & Instagram » pour que l'IA puisse proposer des brouillons.</p>
                @endif
            </div>

            <div class="mt-5 grid gap-4 xl:grid-cols-3">
                @foreach ($langues as $l => $nomLangue)
                    <fieldset class="rounded-xl border border-gray-200 p-4" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                        <legend class="px-1 text-sm font-bold text-qp-800" dir="ltr">{{ $nomLangue }} @if ($l === 'fr')<span class="font-normal text-red-500">*</span>@endif</legend>
                        <label for="b-t-{{ $l }}" class="qp-label">Titre</label>
                        <input id="b-t-{{ $l }}" type="text" wire:model="form.titre_{{ $l }}" maxlength="160" class="qp-champ">
                        @error('form.titre_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        <label for="b-r-{{ $l }}" class="qp-label mt-3">Résumé (pour Google, 155 caractères)</label>
                        <textarea id="b-r-{{ $l }}" wire:model="form.resume_{{ $l }}" rows="2" maxlength="300" class="qp-champ"></textarea>
                        @error('form.resume_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        <label for="b-c-{{ $l }}" class="qp-label mt-3">Texte</label>
                        <textarea id="b-c-{{ $l }}" wire:model="form.contenu_{{ $l }}" rows="16" class="qp-champ font-mono text-xs leading-relaxed"></textarea>
                        @error('form.contenu_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-gray-500">Mise en forme du texte : une ligne vide entre deux paragraphes · <code>## Intertitre</code> · <code>**gras**</code> · <code>- élément de liste</code> · <code>&gt; citation</code>.</p>

            @if ($ouvert)
                <div class="mt-5 grid gap-5 lg:grid-cols-[16rem_1fr]">
                    <div>
                        <p class="qp-label">Photo de couverture</p>
                        <div class="aspect-[4/3] overflow-hidden rounded-lg bg-gray-100">
                            @if ($ouvert->urlImage())<img src="{{ $ouvert->urlImage() }}" alt="" class="size-full object-cover">@else<div class="flex size-full items-center justify-center text-3xl text-gray-300"><i class="bi bi-image"></i></div>@endif
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <label class="qp-bouton-clair cursor-pointer text-sm"><i class="bi bi-upload"></i> Choisir<input type="file" wire:model="couverture" accept="image/jpeg,image/png,image/webp" class="sr-only"></label>
                            @if ($ouvert->image)<button type="button" wire:click="retirerCouverture" class="qp-bouton-icone text-red-600" aria-label="Retirer la couverture"><i class="bi bi-trash"></i></button>@endif
                            <span wire:loading wire:target="couverture" class="text-xs text-gray-500">Envoi…</span>
                        </div>
                        @error('couverture')<p class="qp-erreur">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <p class="qp-label">Photos de l'article <span class="font-normal text-gray-500">(mariage réel : affichées sous le texte, {{ \App\Livewire\SiteVitrine\Blog::MAX_PHOTOS }} au plus)</span></p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($ouvert->photos as $p)
                                <div class="group relative size-24 overflow-hidden rounded-lg" wire:key="bp-{{ $p->id }}">
                                    <img src="{{ $p->url() }}" alt="" class="size-full object-cover">
                                    <button type="button" wire:click="supprimerPhoto({{ $p->id }})" class="absolute top-1 right-1 rounded bg-white/90 px-1.5 text-red-600 opacity-0 group-hover:opacity-100" aria-label="Supprimer la photo"><i class="bi bi-x-lg"></i></button>
                                </div>
                            @endforeach
                            <label class="flex size-24 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 text-xs text-gray-500 hover:border-qp-400">
                                <i class="bi bi-plus-lg text-xl"></i> Ajouter
                                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                            </label>
                        </div>
                        <span wire:loading wire:target="photos" class="text-xs text-gray-500">Envoi des photos…</span>
                        @error('photos')<p class="qp-erreur">{{ $message }}</p>@enderror
                        @error('photos.*')<p class="qp-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>
            @else
                <p class="mt-4 text-xs text-gray-500"><i class="bi bi-image"></i> La photo de couverture et les photos s'ajoutent après le premier enregistrement.</p>
            @endif

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" wire:click="fermer" class="qp-bouton-clair">Fermer</button>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer</button>
            </div>
        </form>
    @endif

    @if ($articles->isNotEmpty())
        <ul class="qp-carte divide-y divide-gray-100">
            @foreach ($articles as $a)
                <li class="flex items-start gap-3 p-4 {{ $a->estEnLigne() ? '' : 'bg-gray-50' }}" wire:key="art-{{ $a->id }}">
                    <div class="size-16 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                        @if ($a->urlImage())<img src="{{ $a->urlImage() }}" alt="" class="size-full object-cover">@else<div class="flex size-full items-center justify-center text-gray-300"><i class="bi bi-image"></i></div>@endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold {{ $a->estEnLigne() ? 'text-gray-900' : 'text-gray-500' }}">{{ $a->titre_fr }}</p>
                        <p class="mt-1.5 flex flex-wrap gap-1.5 text-[0.7rem] font-semibold">
                            <span class="rounded bg-qp-50 px-1.5 py-0.5 text-qp-700">{{ VitrineArticle::TYPES[$a->type] ?? $a->type }}</span>
                            @if ($a->estEnLigne())
                                <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-emerald-700"><i class="bi bi-globe"></i> En ligne depuis le {{ $a->publie_le->format('d/m/Y') }}</span>
                            @elseif ($a->publie)
                                <span class="rounded bg-sky-50 px-1.5 py-0.5 text-sky-700"><i class="bi bi-clock"></i> Programmé le {{ $a->publie_le?->format('d/m/Y H:i') }}</span>
                            @else
                                <span class="rounded bg-gray-200 px-1.5 py-0.5 text-gray-600"><i class="bi bi-pencil"></i> Brouillon</span>
                            @endif
                            @foreach (['ar' => 'AR', 'en' => 'EN'] as $l => $code)
                                @if ($a->aLaLangue($l))
                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-emerald-700"><i class="bi bi-check2"></i> {{ $code }}</span>
                                @else
                                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-amber-700">{{ $code }} à traduire</span>
                                @endif
                            @endforeach
                            @if ($a->photos_count)<span class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-600"><i class="bi bi-images"></i> {{ $a->photos_count }}</span>@endif
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-0.5">
                        <button type="button" wire:click="basculer({{ $a->id }})" class="qp-bouton-icone {{ $a->publie ? 'text-emerald-600' : 'text-gray-400' }}" title="{{ $a->publie ? 'Publié : cliquer pour dépublier' : 'Brouillon : cliquer pour publier' }}"><i class="bi {{ $a->publie ? 'bi-eye-fill' : 'bi-eye-slash' }}"></i></button>
                        <button type="button" wire:click="modifier({{ $a->id }})" class="qp-bouton-icone text-qp-700" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                        <button type="button" wire:click="supprimer({{ $a->id }})" wire:confirm="Supprimer cet article et ses photos ?" class="qp-bouton-icone text-red-600" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                    </div>
                </li>
            @endforeach
        </ul>
    @elseif ($edition === null)
        <div class="qp-carte p-8 text-center text-gray-500"><i class="bi bi-journal-richtext mb-2 block text-3xl text-qp-300"></i> Aucun article pour l'instant. Le blog apparaît sur le site à partir du premier article publié.</div>
    @endif

    @if ($suggestions->isNotEmpty() && $edition === null)
        <div class="qp-carte p-5">
            <h2 class="mb-1 font-bold text-qp-900"><i class="bi bi-lightbulb text-amber-500"></i> Premiers sujets conseillés</h2>
            <p class="mb-3 text-sm text-gray-500">Ce que cherchent les futurs mariés en Tunisie. Cliquez pour préparer l'article (titres français et arabe), puis « Écrire le brouillon » pour que l'IA propose le texte.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($suggestions as $i => $s)
                    <button type="button" wire:click="nouveau({{ $i }})" class="rounded-full border border-qp-100 bg-qp-50 px-3 py-1.5 text-sm text-qp-800 transition hover:border-qp-300 hover:bg-white"><i class="bi bi-plus"></i> {{ $s[1] }}</button>
                @endforeach
            </div>
        </div>
    @endif
</div>
