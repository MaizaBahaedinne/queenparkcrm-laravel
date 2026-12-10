@php use App\Services\Vitrine\Connecteurs; @endphp
<div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
    <form wire:submit="enregistrer" class="space-y-4">
        @if (session('succes'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
        @endif
        @if ($noindex)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><i class="bi bi-cone-striped"></i>
                <b>Site de test (VITRINE_NOINDEX)</b> : il est fermé aux moteurs de recherche et Google Analytics n'y est pas chargé. Réglez les connecteurs sur le vrai site.</div>
        @endif

        @foreach (Connecteurs::CHAMPS as $cle => [$libelle, $aide, $icone, $type, $exemple])
            @php $actif = trim((string) ($valeurs[$cle] ?? '')) !== ''; @endphp
            <div class="qp-carte p-5" wire:key="cx-{{ $cle }}">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $actif ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-gray-400' }}"><i class="bi {{ $icone }} text-lg"></i></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="cx-{{ $cle }}" class="font-bold text-gray-900">{{ $libelle }}</label>
                            <span class="qp-badge {{ $actif ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-500' }}"><i class="bi {{ $actif ? 'bi-check-circle-fill' : 'bi-circle' }}"></i> {{ $actif ? 'Connecté' : 'Non connecté' }}</span>
                        </div>
                        <p class="mt-0.5 text-sm text-gray-500">{{ $aide }}</p>
                        <input id="cx-{{ $cle }}" type="{{ $type === 'url' ? 'url' : 'text' }}" wire:model="valeurs.{{ $cle }}" class="qp-champ mt-2 font-mono text-sm" dir="ltr" placeholder="{{ $exemple }}" autocomplete="off" spellcheck="false">
                        @error('valeurs.'.$cle)<p class="qp-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        @endforeach

        <div class="sticky bottom-4 flex justify-end">
            <button type="submit" class="qp-bouton shadow-lg" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer les connecteurs</button>
        </div>
    </form>

    <aside class="space-y-4">
        <div class="qp-carte p-5">
            <h2 class="mb-3 font-bold text-qp-900"><i class="bi bi-link-45deg text-qp-600"></i> Adresses à déclarer</h2>
            <ul class="space-y-3 text-sm">
                @foreach ($liens as [$nom, $url, $note])
                    <li x-data="{ copie: false }">
                        <p class="font-semibold text-gray-800">{{ $nom }}</p>
                        <div class="mt-1 flex items-center gap-1.5">
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate rounded-md bg-gray-50 px-2 py-1 font-mono text-xs text-qp-700 hover:underline" dir="ltr">{{ $url }}</a>
                            <button type="button" class="qp-bouton-icone size-7" x-on:click="navigator.clipboard.writeText(@js($url)); copie = true; setTimeout(() => copie = false, 1500)" aria-label="Copier l'adresse">
                                <i class="bi" :class="copie ? 'bi-check2 text-emerald-600' : 'bi-copy'"></i></button>
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">{{ $note }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="qp-carte p-5">
            <h2 class="mb-3 font-bold text-qp-900"><i class="bi bi-box-arrow-up-right text-qp-600"></i> Ouvrir les outils</h2>
            <ul class="space-y-1.5 text-sm">
                @foreach ($outils as [$nom, $url])
                    <li><a href="{{ $url }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 font-medium text-qp-800 hover:bg-qp-50">{{ $nom }} <i class="bi bi-arrow-up-right text-xs text-gray-400"></i></a></li>
                @endforeach
            </ul>
        </div>
    </aside>
</div>
