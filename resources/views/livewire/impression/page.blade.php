@php
    use App\Support\Format;
    $postes = $this->postes;
    $file = $this->file;
    $classesEtat = [
        'en_attente' => 'bg-amber-100 text-amber-900',
        'en_cours' => 'bg-sky-100 text-sky-900',
        'erreur' => 'bg-red-100 text-red-800',
        'imprimee' => 'bg-emerald-100 text-emerald-800',
        'ignoree' => 'bg-gray-100 text-gray-700',
    ];
    $lienFiche = fn ($r) => $r ? match ($r->type_service) {
        'salle' => route('pre-reservations.valider', $r),
        'limousine' => route('limousine.fiche', $r),
        default => route('services.fiche', $r),
    } : null;
@endphp
<div wire:poll.30s class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="qp-titre"><i class="bi bi-printer-fill text-qp-600"></i> Impression automatique</h1>
        <p class="text-sm text-gray-500">
            Un PC relié à l'imprimante vient chercher chaque minute les fiches des nouvelles pré-réservations et les imprime (format A7).
            Sans PC actif, rien n'est mis en file.
        </p>
    </div>

    @if (session('succes'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    {{-- Clé montrée une seule fois --}}
    @if ($cleAffichee)
        <section class="rounded-2xl border-2 border-amber-400 bg-amber-50 p-4" x-data="{ copie: false }">
            <h2 class="font-bold text-amber-900"><i class="bi bi-key-fill"></i> Clé du PC « {{ $clePoste }} »</h2>
            <p class="mt-1 text-sm text-amber-900">Copiez-la maintenant dans le fichier de configuration du PC : elle ne sera plus affichée. Ne l'envoyez à personne.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <code class="min-w-0 flex-1 rounded-lg border border-amber-300 bg-surface px-3 py-2 font-mono text-sm break-all text-gray-900" x-ref="cle">{{ $cleAffichee }}</code>
                <button type="button" class="qp-bouton-clair" x-on:click="navigator.clipboard.writeText($refs.cle.textContent.trim()); copie = true">
                    <i class="bi" :class="copie ? 'bi-check2' : 'bi-clipboard'"></i> <span x-text="copie ? 'Copiée' : 'Copier'"></span>
                </button>
                <button type="button" wire:click="masquerCle" class="qp-bouton">C'est noté</button>
            </div>
            <p class="mt-3 text-xs text-gray-600">Adresse du site à mettre dans la configuration : <b class="font-mono">{{ url('/') }}</b></p>
        </section>
    @endif

    {{-- PC d'impression --}}
    <x-qp.section titre="PC d'impression" icone="bi-pc-display">
        @forelse ($postes as $p)
            <div wire:key="poste-{{ $p->id }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 py-3 last:border-0">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">
                        {{ $p->nom }}
                        @if (! $p->actif)
                            <span class="ms-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Désactivé</span>
                        @elseif ($p->enLigne())
                            <span class="ms-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800"><i class="bi bi-circle-fill text-[8px]"></i> En ligne</span>
                        @else
                            <span class="ms-1 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800"><i class="bi bi-circle-fill text-[8px]"></i> Hors ligne</span>
                        @endif
                    </p>
                    @if ($p->enLigne() && $p->libelleImprimante())
                        <p @class(['text-sm font-semibold', 'text-emerald-700' => $p->pret(), 'text-red-700' => ! $p->pret()])><i class="bi bi-printer"></i> {{ $p->libelleImprimante() }}</p>
                    @endif
                    <p class="text-sm text-gray-500">
                        {{ $p->vu_le ? 'Dernier contact : '.$p->vu_le->diffForHumans().' ('.$p->vu_le->format('d/m/Y H:i').')' : 'Jamais connecté' }}
                        @if ($p->ip) · {{ $p->ip }} @endif
                        @if ($p->version) · script {{ $p->version }} @endif
                        · {{ $p->imprimees_count }} fiche(s) imprimée(s)
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="sr-only" for="papier-{{ $p->id }}">Papier</label>
                    <select id="papier-{{ $p->id }}" x-on:change="$wire.changerPapier({{ $p->id }}, $event.target.value)" class="qp-champ w-auto py-1.5 text-sm">
                        @foreach (\App\Models\ImpressionPoste::PAPIERS as $code => $libelle)
                            <option value="{{ $code }}" @selected($p->papier === $code)>Papier {{ $libelle }}</option>
                        @endforeach
                    </select>
                    @if ($p->actif)
                        <button type="button" wire:click="imprimerTest({{ $p->id }})" class="qp-bouton px-3 py-1.5 text-sm"><i class="bi bi-printer"></i> Impression de test</button>
                    @endif
                    <button type="button" wire:click="nouvelleCle({{ $p->id }})" wire:confirm="Créer une nouvelle clé ? L'ancienne ne marchera plus : il faudra mettre la nouvelle sur le PC." class="qp-bouton-clair px-3 py-1.5 text-sm"><i class="bi bi-key"></i> Nouvelle clé</button>
                    <button type="button" wire:click="basculer({{ $p->id }})" class="qp-bouton-clair px-3 py-1.5 text-sm">{{ $p->actif ? 'Désactiver' : 'Activer' }}</button>
                    <button type="button" wire:click="supprimer({{ $p->id }})" wire:confirm="Supprimer ce PC ? Sa clé ne marchera plus." class="rounded-lg px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50"><i class="bi bi-trash"></i></button>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">Aucun PC pour l'instant. Ajoutez-en un : vous recevrez sa clé à mettre dans sa configuration.</p>
        @endforelse

        <form wire:submit="creerPoste" class="mt-4 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1">
                <label for="nom-poste" class="qp-label">Ajouter un PC</label>
                <input wire:model="nom" id="nom-poste" maxlength="60" placeholder="Ex. Accueil" class="qp-champ">
                @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter</button>
        </form>
    </x-qp.section>

    {{-- Installation sur le PC --}}
    <x-qp.section titre="Installer un PC (Windows 10 / 11)" icone="bi-windows">
        <ol class="list-decimal space-y-1 ps-5 text-sm text-gray-700">
            <li>Sur le PC relié à l'imprimante, créez le dossier <code class="font-mono">C:\QueenParkImpression</code>.</li>
            <li>Téléchargez-y les fichiers ci-dessous. Installez <b>Google Chrome</b> et <b>SumatraPDF</b> (installateur 64 bits, sur
                <a href="https://www.sumatrapdfreader.org/download-free-pdf-viewer" target="_blank" rel="noopener" class="text-qp-700 underline">sumatrapdfreader.org</a>) normalement.</li>
            <li>Ajoutez le PC ci-dessus pour obtenir sa clé.</li>
            <li>Clic droit sur <code class="font-mono">installer.ps1</code> → « Exécuter avec PowerShell », et suivez les questions.</li>
        </ol>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach (\App\Http\Controllers\Impression\OutilsController::FICHIERS as $fichier)
                <a href="{{ route('impression.outil', $fichier) }}" class="qp-bouton-clair px-3 py-1.5 text-sm"><i class="bi bi-download"></i> {{ $fichier }}</a>
            @endforeach
        </div>
    </x-qp.section>

    {{-- File --}}
    <x-qp.section :titre="'File d\'impression ('.$file->count().')'" icone="bi-hourglass-split">
        @forelse ($file as $i)
            @php $r = $i->reservation; @endphp
            <div wire:key="file-{{ $i->id }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 py-3 last:border-0">
                <div class="min-w-0">
                    <p class="font-semibold text-gray-900">
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $classesEtat[$i->etat] ?? '' }}">{{ $i->libelleEtat() }}</span>
                        @if ($i->test)<span class="ms-1">Impression de test · {{ $i->poste?->nom }}</span>@elseif ($r)<a href="{{ $lienFiche($r) }}" wire:navigate class="ms-1 hover:underline">{{ $r->libelleService() }} · N° {{ $r->numero ?? $r->id }}</a>@endif
                    </p>
                    <p class="text-sm text-gray-500">
                        {{ $r?->nom_complet }} · demandée {{ $i->created_at?->diffForHumans() }}{{ $i->demandee_par ? ' par '.$i->demandee_par : '' }}
                        @if ($i->essais) · {{ $i->essais }} essai(s) @endif
                    </p>
                    @if ($i->erreur && $i->etat !== 'en_cours')<p class="text-sm text-red-700"><i class="bi bi-exclamation-triangle"></i> {{ $i->erreur }}</p>@endif
                </div>
                <div class="flex gap-2">
                    @if (in_array($i->etat, ['erreur', 'en_cours'], true))
                        <button type="button" wire:click="relancer({{ $i->id }})" class="qp-bouton-clair px-3 py-1.5 text-sm"><i class="bi bi-arrow-clockwise"></i> Relancer</button>
                    @endif
                    <button type="button" wire:click="retirer({{ $i->id }})" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50">Retirer</button>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500"><i class="bi bi-check2-circle text-emerald-700"></i> Rien à imprimer.</p>
        @endforelse
    </x-qp.section>

    {{-- Historique --}}
    <x-qp.section titre="Dernières impressions" icone="bi-clock-history">
        @forelse ($this->historique as $i)
            @php $r = $i->reservation; @endphp
            <div wire:key="hist-{{ $i->id }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 py-2 text-sm last:border-0">
                <span class="min-w-0">
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $classesEtat[$i->etat] ?? '' }}">{{ $i->libelleEtat() }}</span>
                    @if ($i->test)<span class="ms-1 font-semibold text-gray-900">Impression de test</span>@elseif ($r)<a href="{{ $lienFiche($r) }}" wire:navigate class="ms-1 font-semibold text-gray-900 hover:underline">{{ $r->libelleService() }} · N° {{ $r->numero ?? $r->id }}</a>@endif
                    <span class="text-gray-500">{{ $r?->nom_complet }}</span>
                    @if ($i->etat === 'ignoree' && $i->erreur)<span class="text-gray-500">· {{ $i->erreur }}</span>@endif
                </span>
                <span class="text-gray-500">{{ ($i->imprimee_le ?? $i->updated_at)?->format('d/m/Y H:i') }}{{ $i->poste ? ' · '.$i->poste->nom : '' }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Aucune impression pour l'instant.</p>
        @endforelse
    </x-qp.section>
</div>
