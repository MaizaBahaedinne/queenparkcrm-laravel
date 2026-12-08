{{-- 🌗 Menu du thème : Clair, Sombre ou Système ($classeBouton : style du bouton, ex. sur un bandeau violet) --}}
<div class="relative" x-data="choixTheme" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" class="{{ $classeBouton ?? 'qp-bouton-icone size-10 text-lg' }}" :aria-expanded="ouvert" aria-haspopup="menu" aria-label="Thème : clair, sombre ou système" title="Thème">
        <i class="bi" :class="icone()"></i>
    </button>
    <div x-cloak x-show="ouvert" x-transition.origin.top.right role="menu"
        class="absolute right-0 z-40 mt-2 w-44 rounded-xl border border-trait bg-surface p-1.5 text-sm shadow-xl">
        <template x-for="[cle, libelle, icone] in choix" :key="cle">
            <button type="button" role="menuitemradio" :aria-checked="theme === cle" x-on:click="choisir(cle)"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left transition"
                :class="theme === cle ? 'bg-qp-50 font-medium text-qp-800' : 'text-slate-600 hover:bg-slate-100'">
                <i class="bi" :class="icone"></i>
                <span class="flex-1" x-text="libelle"></span>
                <i class="bi bi-check2" x-show="theme === cle"></i>
            </button>
        </template>
    </div>
</div>
