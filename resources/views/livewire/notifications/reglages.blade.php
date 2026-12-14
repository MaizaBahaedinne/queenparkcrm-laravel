@php
    $reglages = $this->reglages;
    $groupes = collect($types)->groupBy('groupe', true);
    $equipeVisible = collect($types)->contains(fn ($t) => $t['origine'] === 'equipe');
@endphp
<div class="mx-auto max-w-4xl">
    <div class="mb-6">
        <h1 class="qp-titre"><i class="bi bi-bell-fill text-qp-600"></i> Mes notifications</h1>
        <p class="text-sm text-gray-500">Choisissez ce que vous recevez dans la cloche 🔔 et sur votre téléphone. Vous ne recevez jamais vos propres actions.</p>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    {{-- 📱 Téléphone --}}
    <section class="qp-carte mb-6 p-4 sm:p-5">
        <h2 class="mb-1 font-bold text-qp-900"><i class="bi bi-phone"></i> Sur mon téléphone</h2>
        @if (! $pushActif)
            <p class="text-sm text-gray-500">Les notifications sur téléphone ne sont pas encore activées sur le serveur (clés à créer par l'administrateur : <code>php artisan queenpark:cles-push</code>).</p>
        @else
            <div x-data="notificationsPush(@js($clePublique))" class="text-sm">
                <p x-show="etat === 'verification'" class="text-gray-500">Vérification…</p>
                <p x-cloak x-show="etat === 'impossible'" class="text-gray-600">Ce navigateur ne peut pas recevoir de notifications. Utilisez Chrome, Edge, Firefox ou Safari récent.</p>
                <p x-cloak x-show="etat === 'ios'" class="text-gray-600"><i class="bi bi-apple"></i> Sur iPhone : installez d'abord l'application (Partager → « Sur l'écran d'accueil »), ouvrez-la depuis l'écran d'accueil, puis revenez ici.</p>
                <p x-cloak x-show="etat === 'refuse'" class="text-amber-800"><i class="bi bi-slash-circle"></i> Les notifications sont bloquées pour ce site dans les réglages du navigateur. Autorisez-les puis rechargez la page.</p>
                <div x-cloak x-show="etat === 'inactif' || etat === 'encours'" class="flex flex-wrap items-center gap-3">
                    <p class="text-gray-600">Cet appareil ne reçoit pas encore les notifications.</p>
                    <button type="button" x-on:click="activer" x-bind:disabled="etat === 'encours'" class="qp-bouton"><i class="bi bi-bell"></i> Activer sur cet appareil</button>
                </div>
                <p x-cloak x-show="etat === 'actif'" class="font-medium text-emerald-700"><i class="bi bi-check-circle-fill"></i> Cet appareil reçoit les notifications.</p>
            </div>

            @if ($this->appareils->isNotEmpty())
                <ul class="mt-4 divide-y divide-gray-100 rounded-lg border border-gray-100">
                    @foreach ($this->appareils as $a)
                        <li wire:key="app-{{ $a->id }}" class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                            <span><i class="bi bi-phone text-qp-700"></i> {{ $a->appareil ?: 'Appareil' }} <span class="text-xs text-gray-400">· depuis le {{ \Illuminate\Support\Carbon::parse($a->cree_le)->format('d/m/Y') }}</span></span>
                            <button type="button" wire:click="oublier({{ $a->id }})" wire:confirm="Ne plus envoyer de notifications à cet appareil ?" class="text-xs font-semibold text-red-700 hover:underline">Retirer</button>
                        </li>
                    @endforeach
                </ul>
                <button type="button" wire:click="tester" class="qp-bouton-clair mt-3"><i class="bi bi-send"></i> Envoyer une notification d'essai</button>
            @endif
        @endif
    </section>

    {{-- 🔔 Types --}}
    <section class="qp-carte p-4 sm:p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-qp-900"><i class="bi bi-list-check"></i> Ce que je reçois</h2>
            <div class="flex flex-wrap gap-2 text-xs">
                <button type="button" wire:click="tout('actif', true)" class="qp-bouton-clair">Tout recevoir</button>
                <button type="button" wire:click="tout('push', false)" class="qp-bouton-clair">Rien sur le téléphone</button>
            </div>
        </div>
        @if ($equipeVisible)
            <p class="mb-3 text-xs text-gray-500"><b>Mon équipe</b> : seulement l'activité des personnes sous moi (« Son manager » sur les fiches de l'équipe, directement ou plus bas). <b>Tout</b> : l'activité de tout le monde.</p>
        @endif

        @forelse ($groupes as $groupe => $liste)
            <h3 class="mt-4 border-b border-gray-100 pb-1 text-xs font-bold uppercase tracking-wide text-gray-500">{{ $groupe }}</h3>
            @foreach ($liste as $type => $t)
                @php $r = $reglages[$type]; @endphp
                <div wire:key="type-{{ $type }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-50 py-2.5 text-sm">
                    <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2">
                        <input type="checkbox" class="size-4 accent-qp-700" @checked($r['actif']) wire:click="changer('{{ $type }}', 'actif', {{ $r['actif'] ? 'false' : 'true' }})">
                        <i class="bi {{ $t['icone'] }} text-qp-700"></i>
                        <span class="{{ $r['actif'] ? 'text-gray-900' : 'text-gray-400 line-through' }}">{{ $t['label'] }}</span>
                    </label>
                    @if ($r['actif'])
                        <div class="flex flex-wrap items-center gap-3">
                            @if ($t['origine'] === 'equipe')
                                <select class="qp-champ !w-auto py-1 text-xs" aria-label="Portée" wire:change="changer('{{ $type }}', 'portee', $event.target.value)">
                                    <option value="equipe" @selected($r['portee'] === 'equipe')>Mon équipe</option>
                                    <option value="tous" @selected($r['portee'] === 'tous')>Tout</option>
                                </select>
                            @endif
                            <label class="flex cursor-pointer items-center gap-1.5 text-xs text-gray-600">
                                <input type="checkbox" class="size-4 accent-qp-700" @checked($r['push']) wire:click="changer('{{ $type }}', 'push', {{ $r['push'] ? 'false' : 'true' }})">
                                <i class="bi bi-phone"></i> Téléphone
                            </label>
                        </div>
                    @endif
                </div>
            @endforeach
        @empty
            <p class="text-sm text-gray-500">Aucune notification ne correspond aux pages de votre compte.</p>
        @endforelse
    </section>
</div>
