{{-- Barre du haut des espaces de service (serveurs, troupe, limousine, photographe, artistes) :
     logo, notifications (notes de la direction), avatar et menu du compte (profil, apparence, interface, déconnexion). --}}
@php($utilisateur = auth()->user())
<header class="sticky top-0 z-30 border-b border-trait bg-surface/85 backdrop-blur-md print:hidden">
    <div class="mx-auto flex h-16 w-full {{ $largeur ?? 'max-w-6xl' }} items-center gap-2 px-4 sm:gap-3 sm:px-6">
        <a href="{{ $accueil }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3">
            <img src="{{ asset('images/q-menu.png') }}" alt="" class="size-10 shrink-0 rounded-xl bg-marque-800 p-1.5 shadow-sm">
            <span class="min-w-0 leading-tight">
                <span class="block text-[15px] font-bold tracking-wide text-marque-900">Queen Park</span>
                <span class="block truncate text-xs font-medium text-slate-500">{{ $sousTitre }}</span>
            </span>
        </a>
        @if ($autresPages ?? null)
            <a href="{{ $autresPages }}" wire:navigate class="qp-bouton-icone size-10 text-lg text-slate-500" title="Autres pages" aria-label="Autres pages"><i class="bi bi-grid"></i></a>
        @endif
        @if (\App\Livewire\Barre\NotesService::visible($utilisateur))
            <livewire:barre.notes-service :icone="\App\Livewire\Barre\Notifications::visible($utilisateur) ? 'megaphone' : 'bell'" :key="'notes-service'" />
        @endif
        @if (\App\Livewire\Barre\Notifications::visible($utilisateur))
            <livewire:barre.notifications :key="'notifications'" />
        @endif
        @include('layouts.partials.installer-app', ['classeBouton' => 'qp-bouton-icone size-10 text-lg text-slate-500'])
        <livewire:barre.profil :key="'profil'" />
    </div>
</header>
