{{-- « Aller à » une date dans le calendrier (à placer dans un bloc x-data="calendrier(...)"), comme l'ancien planning. --}}
<div class="mb-3 flex flex-wrap items-center justify-end gap-2" x-data="{ date: '' }">
    <label class="flex items-stretch overflow-hidden rounded-lg border border-gray-300 bg-surface shadow-sm focus-within:ring-2 focus-within:ring-qp-400">
        <span class="inline-flex items-center gap-1.5 bg-qp-50 px-3 text-sm font-semibold text-qp-800"><i class="bi bi-search"></i> Aller à</span>
        <input type="date" x-model="date" x-on:change="chercher(date)" class="border-0 bg-transparent px-2 py-1.5 text-sm text-gray-800 focus:ring-0" aria-label="Aller à la date">
    </label>
    <button type="button" x-show="date" x-cloak x-on:click="date = ''; chercher('')" class="qp-bouton-icone" title="Effacer la recherche" aria-label="Effacer la recherche"><i class="bi bi-x-lg"></i></button>
</div>
