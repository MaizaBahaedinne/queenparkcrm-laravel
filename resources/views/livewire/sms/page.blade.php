@php
    use App\Livewire\Sms\Page;
    use App\Services\WhatsApp\FileMessages;
    use App\Services\WhatsApp\Sms;
    use App\Support\LienReservation;
    $c = $this->compteurs;
    $statuts = ['en_attente' => 'bg-amber-100 text-amber-800', 'erreur' => 'bg-red-100 text-red-800', 'numero_invalide' => 'bg-red-100 text-red-800', 'envoye' => 'bg-emerald-100 text-emerald-800', 'ignore' => 'bg-gray-100 text-gray-600'];
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-phone text-sky-600"></i> Messages téléphone (SMS)</h1>
            <p class="text-sm text-gray-500">
                @if ($allume)
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800">Allumé</span> expéditeur « {{ $expediteur }} », les SMS partent tout seuls
                @elseif ($pret)
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">Éteint</span> les nouveaux messages ne sont pas préparés en SMS
                @else
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-700">Pas connecté</span> mettez le code de votre pack SMS
                @endif
                · {{ $c['mois'] }} SMS envoyé{{ $c['mois'] > 1 ? 's' : '' }} ce mois
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('whatsapp') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-whatsapp"></i> WhatsApp</a>
            @can('connexions')
                <a href="{{ route('sms.connexion') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-key"></i> Connexion SMS</a>
            @endcan
            <button type="button" wire:click="verifier" wire:loading.attr="disabled" wire:target="verifier" class="qp-bouton-clair"><i class="bi bi-arrow-repeat" wire:loading.class="animate-spin" wire:target="verifier"></i> Vérifier maintenant</button>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif
    @unless ($pret)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Le canal SMS n'est pas encore connecté.
            @can('connexions') <a href="{{ route('sms.connexion') }}" wire:navigate class="font-bold underline">Mettre le code du fournisseur SMS</a>
            @else Demandez à un administrateur de mettre le code du fournisseur SMS. @endcan
        </div>
    @endunless

    <div class="mb-3 flex flex-wrap items-center gap-1 rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="SMS">
        @foreach (Page::ONGLETS as $cle => [$libelle, $icone])
            <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                <i class="bi {{ $icone }}"></i> {{ $libelle }}
                @if (! empty($c[$cle]))<span class="ms-1 rounded-full px-1.5 text-xs {{ $cle === 'invalides' ? 'bg-gray-500' : 'bg-red-600' }} text-white">{{ $c[$cle] }}</span>@endif
            </button>
        @endforeach
    </div>
    @if ($onglet === 'groupe')
        <livewire:sms.message-groupe />
    @else
    <p class="mb-4 text-xs text-gray-500">Les textes sont ceux de WhatsApp (onglet « Textes des messages »), sans émojis ni gras. Les numéros se corrigent dans WhatsApp › Numéros prestataires ou dans le contrat.</p>

    @if ($allume && $onglet === 'attente' && $messages->isNotEmpty())
        <div x-data="{ enCours: false, total: 0, etat: '' }" class="mb-4 flex flex-wrap items-center gap-3">
            <button type="button" class="qp-bouton" x-bind:disabled="enCours"
                x-on:click="enCours = true; total = 0; etat = 'Envoi en cours…';
                    (async () => {
                        try {
                            while (true) {
                                const b = await $wire.envoyerLot();
                                total += b.envoyes;
                                etat = total + ' envoyé(s), ' + b.restants + ' restant(s)' + (b.erreur ? '. Arrêté : ' + b.erreur : '');
                                if (! (b.restants > 0 && ! b.erreur && b.envoyes > 0)) break;
                            }
                        } catch (e) { etat = 'Connexion perdue. Cliquez encore pour continuer.'; }
                        enCours = false;
                    })()"><i class="bi bi-send-fill"></i> Envoyer tout</button>
            <span x-text="etat" aria-live="polite" class="text-sm font-medium text-gray-700"></span>
        </div>
    @endif

    @if ($messages->isEmpty())
        <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i>Aucun SMS ici.</div>
    @else
        <div class="space-y-3">
            @foreach ($messages as $m)
                @php [$dest, $couleurDest, $iconeDest] = Page::destination($m->type, $m->source); @endphp
                <article wire:key="sms-{{ $m->id }}" class="qp-carte p-4">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $couleurDest }}"><i class="bi {{ $iconeDest }}"></i> {{ $dest }}</span>
                        <span class="rounded-full bg-qp-50 px-2 py-0.5 font-semibold text-qp-800">{{ $libelleType($m->type) }}</span>
                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $statuts[$m->statut] ?? 'bg-gray-100' }}">{{ FileMessages::STATUTS[$m->statut] ?? $m->statut }}</span>
                        @if ($m->id_reservation)
                            <a href="{{ LienReservation::fiche($m->type_service, $m->id_reservation) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">{{ LienReservation::numero($m->type_service, $m->numero, $m->id_reservation) }}</a>
                        @endif
                        <span class="ms-auto text-gray-500">{{ \Illuminate\Support\Carbon::parse($m->date_creation)->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="text-sm"><b class="text-gray-900">{{ $m->destinataire }}</b>
                        <span class="text-gray-500">· {{ $m->telephone ? '+'.$m->telephone : ($m->telephone_brut ? 'numéro invalide : '.$m->telephone_brut : 'pas de numéro') }}</span></p>
                    <p class="mt-2 rounded-lg bg-sky-50 px-3 py-2 text-sm break-words whitespace-pre-wrap text-gray-800" dir="auto">{{ $m->message }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ mb_strlen($m->message) }} caractères · {{ Sms::parts($m->message) }} SMS</p>
                    @if ($m->erreur)<p class="mt-2 text-xs text-red-700"><i class="bi bi-exclamation-octagon"></i> {{ $m->erreur }}</p>@endif
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if (in_array($m->statut, ['en_attente', 'erreur'], true))
                            @if ($pret && $m->telephone)
                                <button type="button" wire:click="envoyer({{ $m->id }})" wire:loading.attr="disabled" class="qp-bouton py-1.5 text-sm"><i class="bi bi-send"></i> Envoyer</button>
                            @endif
                            <button type="button" x-data="{ copie: false }" x-on:click="navigator.clipboard.writeText(@js($m->message)).then(() => copie = true)" class="qp-bouton-clair py-1.5 text-sm">
                                <i class="bi bi-clipboard"></i> <span x-text="copie ? 'Copié' : 'Copier'">Copier</span></button>
                        @endif
                        @if (in_array($m->statut, ['en_attente', 'erreur', 'numero_invalide'], true))
                            <button type="button" wire:click="ignorer({{ $m->id }})" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-x-lg"></i> Ne pas envoyer</button>
                        @else
                            <span class="text-xs text-gray-500">{{ $m->statut === 'envoye' ? 'Envoyé' : 'Ignoré' }} par {{ $m->envoye_par ?: '—' }}{{ $m->date_envoi ? ' le '.\Illuminate\Support\Carbon::parse($m->date_envoi)->format('d/m/Y à H:i') : '' }}</span>
                            <button type="button" wire:click="remettre({{ $m->id }})" wire:confirm="Remettre ce SMS dans « À envoyer » ?" class="qp-bouton-clair py-1 text-xs"><i class="bi bi-arrow-counterclockwise"></i> Renvoyer</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $messages->links() }}</div>
    @endif
    @endif
</div>
