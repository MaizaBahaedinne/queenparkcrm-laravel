@php
    use App\Livewire\WhatsApp\Page;
    use App\Services\WhatsApp\FileMessages;
    use App\Services\WhatsApp\Fetes;
    use App\Services\WhatsApp\Notifications;
    use App\Support\LienReservation;
    $c = $this->compteurs;
    $badge = ['attente' => $c['attente'], 'invalides' => $c['invalides'], 'fetes' => $c['fetes']];
    $statuts = ['en_attente' => 'bg-amber-100 text-amber-800', 'erreur' => 'bg-red-100 text-red-800', 'numero_invalide' => 'bg-red-100 text-red-800', 'envoye' => 'bg-emerald-100 text-emerald-800', 'ignore' => 'bg-gray-100 text-gray-600'];
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-whatsapp text-emerald-600"></i> Messages WhatsApp</h1>
            <p class="text-sm text-gray-500">Les messages sont préparés tout seuls (contrats, paiements, rappels, prestataires…). Un clic ouvre WhatsApp avec le texte prêt.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('sms') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-phone"></i> SMS</a>
            @can('connexions')
                <a href="{{ route('whatsapp.connexion') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-plug"></i> Connexion WhatsApp</a>
            @endcan
            <button type="button" wire:click="verifier" wire:loading.attr="disabled" wire:target="verifier" class="qp-bouton-clair"><i class="bi bi-arrow-repeat" wire:loading.class="animate-spin" wire:target="verifier"></i> Vérifier maintenant</button>
        </div>
    </div>

    @if ($modeApi)
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            <span><i class="bi bi-lightning-charge-fill"></i> <b>Envoi automatique allumé :</b> les messages dont le texte est approuvé par Meta partent tout seuls. Les autres s'envoient d'un clic.</span>
            <button type="button" wire:click="envoyerApi" wire:loading.attr="disabled" wire:target="envoyerApi" class="qp-bouton ms-auto py-1.5 text-sm"><i class="bi bi-send-fill"></i> Envoyer maintenant</button>
        </div>
    @endif

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="mb-5 flex flex-wrap gap-1 rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Messages WhatsApp">
        @foreach (Page::ONGLETS as $cle => [$libelle, $icone])
            <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                <i class="bi {{ $icone }}"></i> {{ $libelle }}
                @if (! empty($badge[$cle]))<span class="ms-1 rounded-full px-1.5 text-xs {{ $cle === 'invalides' ? 'bg-gray-500' : 'bg-red-600' }} text-white">{{ $badge[$cle] }}</span>@endif
            </button>
        @endforeach
    </div>

    {{-- ───────────── Fêtes : réglages au-dessus de la liste ───────────── --}}
    @if ($onglet === 'fetes')
        <form wire:submit="enregistrerFetes" class="mb-6 space-y-4">
            <div class="qp-carte flex flex-wrap items-center gap-3 p-4 text-sm">
                <p class="w-full text-gray-600">Le jour de la fête, les vœux sont préparés ici tout seuls à partir de 8 h. Les dates 🌙 suivent la lune : corrigez-les si l'annonce officielle est différente.</p>
                <label for="f-fetes-clients" class="font-semibold">Envoyer à :</label>
                <select wire:model="fetesClients" id="f-fetes-clients" class="qp-champ w-auto">
                    <option value="avenir">Clients avec un événement à venir</option>
                    <option value="tous">Tous les clients (anciens aussi)</option>
                </select>
                <span class="text-gray-500">{{ $nbClientsFetes }} numéro{{ $nbClientsFetes > 1 ? 's' : '' }} WhatsApp</span>
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($fetes as $code => $f)
                    @php [$nom, $icone, , , $lunaire] = Fetes::LISTE[$code]; @endphp
                    <div wire:key="fete-{{ $code }}" class="qp-carte p-4">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h2 class="font-bold text-qp-900">{{ $icone }} {{ $nom }}</h2>
                            <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="fetes.{{ $code }}.actif" class="size-4 rounded border-gray-300 text-qp-700"> Actif</label>
                        </div>
                        <label class="qp-label" for="f-date-{{ $code }}">{{ $lunaire ? '🌙 Date' : 'Date' }}</label>
                        <input type="date" id="f-date-{{ $code }}" wire:model="fetes.{{ $code }}.date" @readonly(! $lunaire) class="qp-champ mb-2 sm:max-w-xs {{ $lunaire ? '' : 'bg-gray-50' }}">
                        @error("fetes.$code.date") <p class="qp-erreur">{{ $message }}</p> @enderror
                        <textarea wire:model="fetes.{{ $code }}.texte" rows="5" dir="auto" aria-label="Texte : {{ $nom }}" class="qp-champ text-sm"></textarea>
                        @error("fetes.$code.texte") <p class="qp-erreur">{{ $message }}</p> @enderror
                        @include('livewire.whatsapp.partials.texte-sms', ['champ' => "fetes.$code.sms", 'titre' => $nom])
                        <button type="button" wire:click="preparerFete('{{ $code }}')" wire:confirm="Préparer les vœux « {{ $nom }} » pour {{ $nbClientsFetes }} client(s) ?" class="qp-bouton-clair mt-2 py-1.5 text-sm"><i class="bi bi-send"></i> Préparer maintenant</button>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-500"><code>{client}</code> = nom du client · <code>{maries}</code> = noms des mariés</p>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les fêtes</button>
        </form>
        <h2 class="mb-3 font-bold text-qp-900">Vœux à envoyer ({{ $c['fetes'] }})</h2>
    @endif

    {{-- ───────────── Listes de messages ───────────── --}}
    @if ($messages !== null)
        @if ($onglet === 'invalides')
            <p class="mb-3 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Ces messages attendent un numéro valide. Corrigez le numéro (fiche du contrat, Administration ou Numéros prestataires) : le message revient tout seul dans « À envoyer ».</p>
        @endif
        @if ($messages->isEmpty())
            <div class="qp-carte py-14 text-center text-gray-500"><i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i>
                {{ ['attente' => 'Rien à envoyer. 👍', 'fetes' => 'Aucun vœu à envoyer.', 'invalides' => 'Aucun numéro manquant.', 'historique' => 'Aucun message envoyé pour le moment.'][$onglet] }}</div>
        @else
            <div class="space-y-3">
                @foreach ($messages as $m)
                    @php [$dest, $couleurDest, $iconeDest] = Page::destination($m->source); @endphp
                    <article wire:key="wa-{{ $m->id }}" class="qp-carte p-4">
                        <div class="mb-2 flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $couleurDest }}"><i class="bi {{ $iconeDest }}"></i> {{ $dest }}</span>
                            <span class="rounded-full bg-qp-50 px-2 py-0.5 font-semibold text-qp-800">{{ Page::libelleType($m->type) }}</span>
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $statuts[$m->statut] ?? 'bg-gray-100' }}">{{ FileMessages::STATUTS[$m->statut] ?? $m->statut }}</span>
                            @if ($m->id_reservation)
                                <a href="{{ LienReservation::fiche($m->type_service, $m->id_reservation) }}" wire:navigate class="font-semibold text-qp-700 hover:underline">{{ LienReservation::numero($m->type_service, $m->numero, $m->id_reservation) }}</a>
                            @endif
                            <span class="ms-auto text-gray-500">{{ \Illuminate\Support\Carbon::parse($m->date_creation)->format('d/m/Y H:i') }}</span>
                        </div>
                        <p class="text-sm"><b class="text-gray-900">{{ $m->destinataire }}</b>
                            <span class="text-gray-500">· {{ $m->telephone ? '+'.$m->telephone : ($m->telephone_brut ? 'numéro invalide : '.$m->telephone_brut : 'pas de numéro') }}</span></p>
                        <div x-data="{ ouvert: false }" class="mt-2">
                            <p class="rounded-lg bg-emerald-50/60 px-3 py-2 text-sm break-words whitespace-pre-wrap text-gray-800" :class="ouvert ? '' : 'line-clamp-4'" dir="auto">{{ $m->message }}</p>
                            <button type="button" x-on:click="ouvert = !ouvert" class="mt-0.5 text-xs font-semibold text-qp-700 hover:underline" x-text="ouvert ? 'Réduire' : 'Voir tout le message'"></button>
                        </div>
                        @if ($m->erreur)<p class="mt-2 text-xs text-red-700"><i class="bi bi-exclamation-octagon"></i> {{ $m->erreur }}</p>@endif
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @if (in_array($m->statut, ['en_attente', 'erreur'], true) && $m->telephone)
                                <a href="{{ FileMessages::lien($m->telephone, $m->message, 'web') }}" target="_blank" rel="noopener" wire:click="marquerEnvoye({{ $m->id }})"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-700"><i class="bi bi-whatsapp"></i> Envoyer (WhatsApp Web)</a>
                                <a href="{{ FileMessages::lien($m->telephone, $m->message, 'app') }}" wire:click="marquerEnvoye({{ $m->id }})"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-600 px-3 py-1.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50"><i class="bi bi-phone"></i> Application</a>
                            @endif
                            @if (in_array($m->statut, ['en_attente', 'erreur', 'numero_invalide'], true))
                                <button type="button" wire:click="ignorer({{ $m->id }})" class="qp-bouton-clair py-1.5 text-sm"><i class="bi bi-x-lg"></i> Ne pas envoyer</button>
                            @else
                                <span class="text-xs text-gray-500">{{ $m->statut === 'envoye' ? 'Envoyé' : 'Ignoré' }} par {{ $m->envoye_par ?: '—' }}{{ $m->date_envoi ? ' le '.\Illuminate\Support\Carbon::parse($m->date_envoi)->format('d/m/Y à H:i') : '' }}</span>
                                <button type="button" wire:click="remettre({{ $m->id }})" class="qp-bouton-clair py-1 text-xs"><i class="bi bi-arrow-counterclockwise"></i> Remettre à envoyer</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $messages->links() }}</div>
        @endif
    @endif

    {{-- ───────────── Administration ───────────── --}}
    @if ($onglet === 'admins')
        <form wire:submit="enregistrerAdmins" class="space-y-4">
            <p class="text-sm text-gray-600">Les personnes de Queen Park qui reçoivent un message à chaque nouveau contrat et / ou paiement, pour les services choisis.</p>
            @foreach ($admins as $id => $a)
                <div wire:key="admin-{{ $id }}" class="qp-carte p-4">
                    <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                        <div><label class="qp-label" for="a-nom-{{ $id }}">Nom</label><input id="a-nom-{{ $id }}" wire:model="admins.{{ $id }}.nom" class="qp-champ">@error("admins.$id.nom") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                        <div><label class="qp-label" for="a-tel-{{ $id }}">Numéro WhatsApp</label><input id="a-tel-{{ $id }}" wire:model="admins.{{ $id }}.telephone" placeholder="22 123 456" class="qp-champ">@error("admins.$id.telephone") <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                        <div class="flex items-end gap-3">
                            <label class="inline-flex items-center gap-1.5 pb-2 text-sm"><input type="checkbox" wire:model="admins.{{ $id }}.actif" class="size-4 rounded border-gray-300 text-qp-700"> Actif</label>
                            <button type="button" wire:click="supprimerAdmin({{ $id }})" wire:confirm="Supprimer {{ $a['nom'] }} ?" class="mb-1 rounded-lg p-2 text-red-600 hover:bg-red-50" aria-label="Supprimer {{ $a['nom'] }}"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        <fieldset class="flex flex-wrap items-center gap-2"><legend class="sr-only">Services</legend><span class="font-semibold text-gray-600">Services :</span>
                            @foreach (Notifications::SERVICES as $s => $l)<label class="inline-flex items-center gap-1"><input type="checkbox" wire:model="admins.{{ $id }}.services" value="{{ $s }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $l }}</label>@endforeach
                        </fieldset>
                        <fieldset class="flex flex-wrap items-center gap-2"><legend class="sr-only">Opérations</legend><span class="font-semibold text-gray-600">Opérations :</span>
                            @foreach (Notifications::EVENEMENTS_ADMIN as $e => $l)<label class="inline-flex items-center gap-1"><input type="checkbox" wire:model="admins.{{ $id }}.evenements" value="{{ $e }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $l }}</label>@endforeach
                        </fieldset>
                    </div>
                </div>
            @endforeach
            <div class="qp-carte border-dashed p-4">
                <h2 class="mb-2 font-bold text-qp-900"><i class="bi bi-plus-circle"></i> Ajouter une personne</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="qp-label" for="n-nom">Nom</label><input id="n-nom" wire:model="nouvelAdmin.nom" class="qp-champ"></div>
                    <div><label class="qp-label" for="n-tel">Numéro WhatsApp</label><input id="n-tel" wire:model="nouvelAdmin.telephone" placeholder="22 123 456" class="qp-champ">@error('nouvelAdmin.telephone') <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                </div>
                <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <span class="flex flex-wrap items-center gap-2"><span class="font-semibold text-gray-600">Services :</span>
                        @foreach (Notifications::SERVICES as $s => $l)<label class="inline-flex items-center gap-1"><input type="checkbox" wire:model="nouvelAdmin.services" value="{{ $s }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $l }}</label>@endforeach</span>
                    <span class="flex flex-wrap items-center gap-2"><span class="font-semibold text-gray-600">Opérations :</span>
                        @foreach (Notifications::EVENEMENTS_ADMIN as $e => $l)<label class="inline-flex items-center gap-1"><input type="checkbox" wire:model="nouvelAdmin.evenements" value="{{ $e }}" class="size-4 rounded border-gray-300 text-qp-700"> {{ $l }}</label>@endforeach</span>
                </div>
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer</button>
        </form>
    @endif

    {{-- ───────────── Numéros des prestataires ───────────── --}}
    @if ($onglet === 'contacts')
        <form wire:submit="enregistrerContacts" class="space-y-4">
            <p class="text-sm text-gray-600">Le numéro WhatsApp de chaque prestataire : il reçoit un message à chaque réservation, modification, annulation, et la veille.</p>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($contacts as $type => [$titre, $icone, $liste])
                    <section class="qp-carte p-4" wire:key="contacts-{{ $type }}">
                        <h2 class="mb-3 font-bold text-qp-900"><i class="bi {{ $icone }}"></i> {{ $titre }}</h2>
                        @forelse ($liste as $ct)
                            <div class="mb-2 grid grid-cols-[1fr_12rem] items-center gap-2">
                                <label for="t-{{ $type }}-{{ $ct->id }}" class="truncate text-sm font-medium text-gray-800">{{ $ct->nom }}</label>
                                <div>
                                    <input id="t-{{ $type }}-{{ $ct->id }}" wire:model="telephones.{{ $type }}.{{ $ct->id }}" placeholder="22 123 456" class="qp-champ py-1.5 text-sm {{ trim((string) ($telephones[$type][$ct->id] ?? '')) === '' ? 'border-amber-300' : '' }}">
                                    @error("telephones.$type.$ct->id") <p class="qp-erreur">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">Aucun.</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
            <div class="qp-carte border-dashed p-4">
                <h2 class="mb-2 font-bold text-qp-900"><i class="bi bi-plus-circle"></i> Ajouter une troupe ou une voiture</h2>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><label class="qp-label" for="c-type">Type</label><select id="c-type" wire:model="nouveauContact.type" class="qp-champ"><option value="troupe">Troupe</option><option value="limousine">Limousine</option></select></div>
                    <div><label class="qp-label" for="c-nom">Nom (comme dans les réservations)</label><input id="c-nom" wire:model="nouveauContact.nom" class="qp-champ"></div>
                    <div><label class="qp-label" for="c-tel">Numéro WhatsApp</label><input id="c-tel" wire:model="nouveauContact.telephone" placeholder="22 123 456" class="qp-champ">@error('nouveauContact.telephone') <p class="qp-erreur">{{ $message }}</p> @enderror</div>
                </div>
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les numéros</button>
        </form>
    @endif

    {{-- ───────────── Textes des messages ───────────── --}}
    @if ($onglet === 'modeles')
        <form wire:submit="enregistrerModeles" class="space-y-4">
            <div class="qp-carte p-4">
                <label for="f-url" class="font-bold text-qp-900"><i class="bi bi-globe"></i> Adresse de l'espace client <span class="text-sm font-normal text-gray-500">(envoyée dans <code>{acces}</code>)</span></label>
                <input id="f-url" wire:model="urlEspaceClient" placeholder="{{ $urlParDefaut }}" class="qp-champ mt-2">
                <p class="mt-1 text-xs text-gray-500">Vide = l'adresse de cette application : {{ $urlParDefaut }}</p>
                @error('urlEspaceClient') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs text-gray-500">Les mots entre accolades sont remplacés tout seuls : <code>{client}</code> <code>{maries}</code> <code>{date}</code> <code>{heure}</code> <code>{service}</code> <code>{total}</code> <code>{avance}</code> <code>{reste}</code> <code>{montant}</code> <code>{presta}</code> <code>{lieu}</code> <code>{details}</code> <code>{acces}</code>… Un texte désactivé n'est plus préparé.</p>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($modeles as $code => $m)
                    <div wire:key="modele-{{ $code }}" class="qp-carte p-4">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h2 class="font-bold text-qp-900">{{ $titresModeles[$code] ?? $code }} <span class="text-xs font-normal text-gray-400">({{ $code }})</span></h2>
                            <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="modeles.{{ $code }}.actif" class="size-4 rounded border-gray-300 text-qp-700"> Actif</label>
                        </div>
                        <textarea wire:model="modeles.{{ $code }}.texte" rows="7" dir="auto" aria-label="Texte : {{ $titresModeles[$code] ?? $code }}" class="qp-champ font-mono text-xs"></textarea>
                        @error("modeles.$code.texte") <p class="qp-erreur">{{ $message }}</p> @enderror
                        @include('livewire.whatsapp.partials.texte-sms', ['champ' => "modeles.$code.sms", 'titre' => $titresModeles[$code] ?? $code])
                    </div>
                @endforeach
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les textes</button>
        </form>
    @endif
</div>
