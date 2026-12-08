@php
    use App\Support\Format;
    $r = $this->resume;
    $categories = config('queenpark.limousine.categories_depenses');
    $nomsMois = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => ucfirst(\Illuminate\Support\Carbon::create(2000, $m, 1)->locale('fr')->translatedFormat('F'))]);
    $periode = $mois ? $nomsMois[$mois].' '.$annee : 'Année '.$annee;
    $pic = $this->parMois->sortByDesc('courses')->first();
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('limousine') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning de la limousine</a>
            <h1 class="mt-1 text-2xl font-bold text-qp-900">Caisse de la limousine</h1>
            <p class="text-sm text-gray-500">Courses, dépenses et bénéfice · {{ $periode }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label class="text-sm text-gray-600">Année
                <select wire:model.live="annee" class="qp-champ ms-2 inline-block w-auto py-1.5">
                    @foreach ($this->annees as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm text-gray-600">Mois
                <select wire:model.live="mois" class="qp-champ ms-2 inline-block w-auto py-1.5">
                    <option value="0">Toute l'année</option>
                    @foreach ($nomsMois as $m => $nom)<option value="{{ $m }}">{{ $nom }}</option>@endforeach
                </select>
            </label>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <i class="bi bi-check-circle me-1"></i> {{ session('succes') }}
        </div>
    @endif

    {{-- Chiffres clés --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="qp-carte p-5">
            <p class="text-sm text-gray-500">Chiffre d'affaires</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-qp-900">{{ Format::montant($r['revenu']) }}</p>
            <p class="text-xs text-gray-500">{{ $r['courses'] }} course{{ $r['courses'] > 1 ? 's' : '' }} · encaissé {{ Format::montant($r['encaisse']) }}</p>
        </div>
        <div class="qp-carte p-5">
            <p class="text-sm text-gray-500">Dépenses</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-red-700">{{ Format::montant($r['depenses']) }}</p>
            <p class="text-xs text-gray-500">{{ $this->depenses->count() }} dépense{{ $this->depenses->count() > 1 ? 's' : '' }}</p>
        </div>
        <div class="qp-carte p-5">
            <p class="text-sm text-gray-500">Bénéfice</p>
            <p class="mt-1 text-2xl font-bold tabular-nums {{ $r['benefice'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ Format::montant($r['benefice']) }}</p>
            <p class="text-xs text-gray-500">chiffre d'affaires − dépenses</p>
        </div>
        <div class="qp-carte p-5">
            <p class="text-sm text-gray-500">Dépenses par catégorie</p>
            <ul class="mt-1 space-y-0.5 text-sm">
                @foreach ($categories as $cle => [$label, $ar, $icone])
                    <li class="flex justify-between gap-2"><span class="text-gray-600"><i class="bi {{ $icone }} text-qp-600"></i> {{ $cle }}</span><span class="font-semibold tabular-nums">{{ Format::montant($r['parCategorie'][$cle] ?? 0) }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Nouvelle dépense --}}
        <x-qp.section titre="Nouvelle dépense" icone="bi-plus-circle">
            <form wire:submit="ajouter" class="space-y-4">
                <fieldset>
                    <legend class="qp-label">Catégorie</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($categories as $cle => [$label, $ar, $icone])
                            <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-gray-200 p-2.5 text-sm has-checked:border-marque-600 has-checked:bg-qp-50">
                                <input type="radio" wire:model="categorie" value="{{ $cle }}" class="mt-0.5 accent-marque-800">
                                <span><i class="bi {{ $icone }}"></i> {{ $label }}<span class="block text-xs text-gray-500" dir="rtl">{{ $ar }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    @error('categorie') <p class="qp-erreur">{{ $message }}</p> @enderror
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="montant" class="qp-label">Montant ({{ config('queenpark.devise') }})</label>
                        <input wire:model="montant" id="montant" type="number" step="0.001" min="0.001" required class="qp-champ font-semibold">
                        @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="date_depense" class="qp-label">Date</label>
                        <input wire:model="date_depense" id="date_depense" type="date" max="{{ today()->addDay()->toDateString() }}" required class="qp-champ">
                        @error('date_depense') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="description" class="qp-label">Description (facultatif)</label>
                    <input wire:model="description" id="description" maxlength="255" class="qp-champ" placeholder="Ex. plein d'essence, vidange…">
                    @error('description') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="qp-bouton w-full" wire:loading.attr="disabled" wire:target="ajouter"><i class="bi bi-plus-lg"></i> Enregistrer la dépense</button>
            </form>
        </x-qp.section>

        {{-- Liste des dépenses --}}
        <x-qp.section :titre="'Dépenses · '.$periode" icone="bi-receipt" class="xl:col-span-2">
            @if ($this->depenses->isEmpty())
                <p class="text-sm text-gray-500">Aucune dépense sur cette période.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b border-gray-100 text-left text-gray-500">
                            <th class="py-2 font-medium">Date</th><th class="py-2 font-medium">Catégorie</th><th class="py-2 font-medium">Description</th>
                            <th class="py-2 font-medium">Par</th><th class="py-2 text-right font-medium">Montant</th><th class="py-2"><span class="sr-only">Supprimer</span></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($this->depenses as $d)
                                <tr class="border-b border-gray-50 last:border-0" wire:key="d{{ $d->id }}">
                                    <td class="py-2 whitespace-nowrap">{{ $d->date_depense->format('d/m/Y') }}</td>
                                    <td class="py-2"><i class="bi {{ $categories[$d->categorie][2] ?? 'bi-box' }} text-qp-600"></i> {{ $d->categorie ?: 'Autre' }}</td>
                                    <td class="py-2 text-gray-600">{{ $d->description ?: '—' }}</td>
                                    <td class="py-2 text-gray-500">{{ $d->ajoute_par ?: '—' }}</td>
                                    <td class="py-2 text-right font-semibold tabular-nums">{{ Format::montant($d->montant) }}</td>
                                    <td class="py-2 text-right">
                                        <button type="button" wire:click="supprimer({{ $d->id }})" wire:confirm="Supprimer cette dépense de {{ Format::montant($d->montant) }} ?"
                                                class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-700" aria-label="Supprimer la dépense du {{ $d->date_depense->format('d/m/Y') }}"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-qp.section>
    </div>

    {{-- Mois par mois --}}
    <x-qp.section :titre="'Mois par mois · '.$annee" icone="bi-calendar3" class="mt-6">
        @if ($pic && $pic['courses'] > 0)
            <p class="mb-3 text-sm text-gray-600"><i class="bi bi-star-fill text-amber-500"></i> Mois le plus chargé : <b>{{ $nomsMois[$pic['mois']] }}</b> ({{ $pic['courses'] }} course{{ $pic['courses'] > 1 ? 's' : '' }}).</p>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-100 text-left text-gray-500">
                    <th class="py-2 font-medium">Mois</th><th class="py-2 text-right font-medium">Courses</th><th class="py-2 text-right font-medium">Chiffre d'affaires</th>
                    <th class="py-2 text-right font-medium">Dépenses</th><th class="py-2 text-right font-medium">Bénéfice</th>
                </tr></thead>
                <tbody>
                    @foreach ($this->parMois as $l)
                        <tr wire:key="m{{ $l['mois'] }}" @class(['border-b border-gray-50 last:border-0', 'bg-qp-50' => $mois === $l['mois']])>
                            <td class="py-2"><button type="button" wire:click="$set('mois', {{ $l['mois'] }})" class="font-medium text-qp-800 hover:underline">{{ $nomsMois[$l['mois']] }}</button></td>
                            <td class="py-2 text-right tabular-nums">{{ $l['courses'] ?: '—' }}</td>
                            <td class="py-2 text-right tabular-nums">{{ $l['revenu'] ? Format::montant($l['revenu']) : '—' }}</td>
                            <td class="py-2 text-right tabular-nums text-red-700">{{ $l['depenses'] ? Format::montant($l['depenses']) : '—' }}</td>
                            <td class="py-2 text-right font-semibold tabular-nums {{ $l['benefice'] < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $l['revenu'] || $l['depenses'] ? Format::montant($l['benefice']) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="border-t-2 border-qp-200 font-bold">
                    <td class="py-2">Total {{ $annee }}</td>
                    <td class="py-2 text-right tabular-nums">{{ $this->parMois->sum('courses') }}</td>
                    <td class="py-2 text-right tabular-nums">{{ Format::montant($this->parMois->sum('revenu')) }}</td>
                    <td class="py-2 text-right tabular-nums text-red-700">{{ Format::montant($this->parMois->sum('depenses')) }}</td>
                    <td class="py-2 text-right tabular-nums">{{ Format::montant($this->parMois->sum('benefice')) }}</td>
                </tr></tfoot>
            </table>
        </div>
    </x-qp.section>
</div>
