{{-- 📱 Bouton « Installer l'application » : seulement si le navigateur le propose (Chrome, Edge, Android),
     ou une aide sur iPhone / iPad (Safari : Partager → Sur l'écran d'accueil). Rien si l'application est déjà installée. --}}
<div x-data="installerApp" x-cloak x-show="visible" class="relative">
    <button type="button" x-on:click="installer()" class="{{ $classeBouton ?? 'qp-bouton-icone size-10 text-lg' }}" title="Installer l'application" aria-label="Installer l'application">
        <i class="bi bi-download"></i>
    </button>
    <div x-show="aideIos" x-transition x-on:click.outside="aideIos = false"
         class="absolute right-0 z-40 mt-2 w-72 rounded-xl border border-trait bg-surface p-4 text-sm text-gray-700 shadow-xl">
        <p class="font-bold text-gray-900"><i class="bi bi-phone"></i> Installer sur iPhone / iPad</p>
        <ol class="mt-2 list-decimal space-y-1 ps-5">
            <li>Dans Safari, touchez <i class="bi bi-box-arrow-up"></i> <b>Partager</b>.</li>
            <li>Choisissez <b>« Sur l'écran d'accueil »</b>.</li>
            <li>Touchez <b>Ajouter</b>.</li>
        </ol>
    </div>
</div>
