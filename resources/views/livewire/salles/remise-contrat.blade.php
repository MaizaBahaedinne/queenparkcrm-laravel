@php
    use App\Services\Salles\RemiseContrat as Remise;
    use App\Support\Format;
    $total = $points->count();
    $faits = $points->whereIn('cle', $coches)->count();
    $pourcent = $total ? round($faits * 100 / $total) : 0;
    $noms = $c->noms_maries ?: $c->nom_complet;
@endphp
<div class="mx-auto max-w-5xl space-y-5" @if (! $connecte) wire:poll.4s @endif
    x-data="{
        fenetre: null,
        async ouvrirEcran(url) {
            let options = 'popup=yes,width=1280,height=720';
            try {
                // Gestion des fenêtres (Chrome, Edge) : la fenêtre s'ouvre directement sur l'autre écran
                if ('getScreenDetails' in window) {
                    const d = await window.getScreenDetails();
                    const autre = d.screens.find((s) => s !== d.currentScreen);
                    if (autre) options = `popup=yes,left=${autre.availLeft},top=${autre.availTop},width=${autre.availWidth},height=${autre.availHeight}`;
                }
            } catch (e) {}
            this.fenetre = window.open(url, 'qp-ecran-client', options);
            this.fenetre?.focus();
        },
    }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('contrats.fiche', $c) }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour au contrat</a>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="montrer(null)" class="qp-bouton-clair" title="L'écran client revient à l'accueil"><i class="bi bi-house-heart"></i> Écran : accueil</button>
            <button type="button" x-on:click="ouvrirEcran(@js(route('contrats.ecran', $c)))" class="qp-bouton"><i class="bi bi-display"></i> Ouvrir l'écran client</button>
        </div>
    </div>

    <section class="qp-carte overflow-hidden">
        <div class="bg-marque-900 px-6 py-5 text-white">
            <p class="text-xs font-semibold uppercase tracking-[.2em] text-[#C3A477]">Remise du contrat n° {{ $c->numero ?? $c->id }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $noms ?: 'Client' }}</h1>
            <p class="mt-1 text-sm text-white/70">{{ $c->typeEvenement() ?: 'Événement' }} · Salle {{ $c->salle?->nom ?? '—' }} · {{ ucfirst(Format::date($c->date_reservation, 'l j F Y')) }}</p>
            <div class="mt-4 flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-white/15"><div class="h-full rounded-full bg-[#C3A477] transition-all" style="width: {{ $pourcent }}%"></div></div>
                <span class="text-sm font-bold">{{ $faits }} / {{ $total }}</span>
            </div>
        </div>
        <p class="border-b border-trait bg-amber-50/60 px-6 py-3 text-sm text-gray-700">
            <i class="bi bi-info-circle text-amber-600"></i>
            Ouvrez l'écran client et glissez-le sur l'écran tourné vers le client. Le bouton <i class="bi bi-display"></i> d'un point l'affiche ;
            cocher un point passe l'écran au point suivant.
        </p>
        @if ($remise->terminee_le)
            <p class="bg-emerald-50 px-6 py-3 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle"></i> Remise faite le {{ $remise->terminee_le->format('d/m/Y à H:i') }} par {{ $remise->terminee_par }}.</p>
        @endif
    </section>

    @foreach (Remise::SECTIONS as $section => [$titreSection, $iconeSection])
        @php $liste = $points->where('section', $section); @endphp
        @continue($liste->isEmpty())
        <section class="qp-carte p-5" wire:key="section-{{ $section }}">
            <h2 class="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-widest text-qp-800">
                <span class="flex size-8 items-center justify-center rounded-full bg-marque-50 text-marque-700"><i class="bi {{ $iconeSection }}"></i></span>
                {{ $titreSection }}
                <span class="ms-auto text-xs font-semibold normal-case tracking-normal text-gray-500">{{ $liste->whereIn('cle', $coches)->count() }} / {{ $liste->count() }}</span>
            </h2>
            <ul class="space-y-2">
                @foreach ($liste as $p)
                    @php $fait = in_array($p['cle'], $coches, true); $montre = $affiche === $p['cle']; @endphp
                    <li wire:key="point-{{ $p['cle'] }}" @class(['flex gap-3 rounded-xl border p-3 transition', 'border-emerald-200 bg-emerald-50/60' => $fait, 'border-gray-200' => ! $fait, 'ring-2 ring-[#C3A477]' => $montre])>
                        <button type="button" wire:click="basculer(@js($p['cle']))" @disabled($p['auto'] && $connecte)
                            class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg border-2 {{ $fait ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-gray-300 text-transparent hover:border-emerald-400' }}"
                            aria-pressed="{{ $fait ? 'true' : 'false' }}" aria-label="{{ $fait ? 'Décocher' : 'Cocher' }} : {{ $p['titre'] }}"><i class="bi bi-check-lg"></i></button>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 font-semibold {{ $fait ? 'text-emerald-900' : 'text-qp-900' }}">
                                <i class="bi {{ $p['icone'] }} text-marque-600"></i> {{ $p['titre'] }}
                                @if ($p['video'])
                                    <span class="rounded-full bg-marque-50 px-2 py-0.5 text-[0.65rem] font-semibold text-marque-700"><i class="bi bi-film"></i> vidéo</span>
                                @endif
                            </p>
                            <ul class="mt-1 list-disc space-y-0.5 ps-5 text-sm text-gray-600">
                                @foreach ($p['dire'] as $ligne)<li>{{ $ligne }}</li>@endforeach
                            </ul>
                            @if ($p['auto'])
                                <div class="mt-2 rounded-lg bg-gray-50 px-3 py-2 text-sm">
                                    @if ($c->espace_client_ferme)
                                        <span class="font-semibold text-red-700"><i class="bi bi-lock"></i> L'espace client de ce contrat est fermé.</span>
                                    @elseif ($connecte)
                                        <span class="font-semibold text-emerald-700"><i class="bi bi-check-circle-fill"></i> Connecté · {{ $connecte->telephoneLisible() }}, {{ $connecte->derniere_connexion->diffForHumans() }}</span>
                                    @else
                                        <span class="font-semibold text-amber-700"><i class="bi bi-hourglass-split animate-pulse"></i> En attente de la connexion du client…</span>
                                    @endif
                                    @foreach ($comptes as $a)
                                        <span class="ms-2 text-gray-500">Tél. {{ $a['compte']->telephoneLisible() }} · code <b class="tracking-wider text-gray-800">{{ $a['compte']->codeLisible() }}</b></span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <button type="button" wire:click="montrer(@js($p['cle']))" title="Afficher sur l'écran client"
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $montre ? 'bg-[#C3A477] text-white' : 'bg-gray-100 text-gray-600 hover:bg-marque-50 hover:text-marque-700' }}">
                            <i class="bi bi-display"></i><span class="sr-only">Afficher sur l'écran client</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <div class="flex flex-wrap items-center justify-end gap-3 pb-6">
        @if ($faits < $total)
            <p class="text-sm text-amber-700"><i class="bi bi-exclamation-triangle"></i> {{ $total - $faits }} point(s) non coché(s) : ils seront notés dans l'historique.</p>
        @endif
        <button type="button" wire:click="terminer" wire:confirm="{{ $faits < $total ? 'Certains points ne sont pas cochés. Terminer quand même ?' : 'Terminer la remise du contrat ?' }}" class="qp-bouton"><i class="bi bi-check2-all"></i> Terminer la remise</button>
    </div>
</div>
