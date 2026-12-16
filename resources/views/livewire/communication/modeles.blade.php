@php use App\Livewire\Communication\Modeles; @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-pencil-square text-qp-700"></i> Modèles de messages</h1>
            <p class="text-sm text-gray-500">Les textes envoyés aux clients, aux prestataires et à l'administration, un onglet par canal.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('whatsapp')
                <a href="{{ route('whatsapp') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-whatsapp"></i> Messages WhatsApp</a>
                <a href="{{ route('sms') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-phone"></i> SMS</a>
            @endcan
            @can('email')
                <a href="{{ route('emails') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-envelope"></i> E-mails</a>
            @endcan
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="mb-5 flex flex-wrap gap-1 rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Canaux">
        @foreach (Modeles::ONGLETS as $cle => [$libelle, $icone, $permission])
            @can($permission)
                <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                    <i class="bi {{ $icone }}"></i> {{ $libelle }}
                </button>
            @endcan
        @endforeach
    </div>

    {{-- ───────────── WhatsApp ───────────── --}}
    @if ($onglet === 'whatsapp')
        <form wire:submit="enregistrerWhatsapp" class="space-y-6">
            <div class="qp-carte p-4">
                <label for="f-url" class="font-bold text-qp-900"><i class="bi bi-globe"></i> Adresse de l'espace client <span class="text-sm font-normal text-gray-500">(envoyée dans <code>{acces}</code>)</span></label>
                <input id="f-url" wire:model="urlEspaceClient" placeholder="{{ $urlParDefaut }}" class="qp-champ mt-2">
                <p class="mt-1 text-xs text-gray-500">Vide = l'adresse de cette application : {{ $urlParDefaut }}</p>
                @error('urlEspaceClient') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs text-gray-500">Les mots entre accolades sont remplacés tout seuls : <code>{client}</code> <code>{maries}</code> <code>{date}</code> <code>{heure}</code> <code>{service}</code> <code>{total}</code> <code>{avance}</code> <code>{reste}</code> <code>{jours}</code> <code>{montant}</code> <code>{presta}</code> <code>{lieu}</code> <code>{details}</code> <code>{acces}</code>… Un message désactivé n'est plus préparé, ni en WhatsApp ni en SMS.</p>
            @foreach ($groupes as $g => [$nomGroupe, $iconeGroupe, $liste])
                <section>
                    <h2 class="mb-3 text-lg font-bold text-qp-900"><i class="bi {{ $iconeGroupe }}"></i> {{ $nomGroupe }}</h2>
                    <div class="grid gap-4 lg:grid-cols-2">
                        @foreach ($liste as $m)
                            <div wire:key="wa-{{ $m->code }}" class="qp-carte p-4">
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <h3 class="font-bold text-qp-900">{{ $m->titre }}</h3>
                                    <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="whatsapp.{{ $m->code }}.actif" class="size-4 rounded border-gray-300 text-qp-700"> Actif</label>
                                </div>
                                <textarea wire:model="whatsapp.{{ $m->code }}.texte" rows="7" dir="auto" aria-label="Texte WhatsApp : {{ $m->titre }}" class="qp-champ font-mono text-xs"></textarea>
                                @error("whatsapp.{$m->code}.texte") <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les textes WhatsApp</button>
        </form>
    @endif

    {{-- ───────────── SMS ───────────── --}}
    @if ($onglet === 'sms')
        <form wire:submit="enregistrerSms" class="space-y-6">
            <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                <i class="bi bi-info-circle"></i> Un SMS fait <b>160 caractères</b>. Une seule lettre spéciale (ê, ç, î, émoji, arabe…) le fait passer à <b>70</b> : au-delà, il compte pour 2 ou 3 SMS.
                Laissez un texte vide pour envoyer le texte WhatsApp sans émojis.
                @unless ($smsAllume)
                    <br><i class="bi bi-exclamation-triangle"></i> Les SMS ne partent pas encore : le canal est éteint (Administration → Connexion SMS).
                @endunless
            </div>
            @foreach ($groupes as $g => [$nomGroupe, $iconeGroupe, $liste])
                <section>
                    <h2 class="mb-3 text-lg font-bold text-qp-900"><i class="bi {{ $iconeGroupe }}"></i> {{ $nomGroupe }}</h2>
                    <div class="grid gap-4 lg:grid-cols-2">
                        @foreach ($liste as $m)
                            <div wire:key="sms-{{ $m->code }}" class="qp-carte p-4 {{ $m->actif ? '' : 'opacity-60' }}">
                                <h3 class="font-bold text-qp-900">{{ $m->titre }} @unless ($m->actif)<span class="ms-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">Désactivé</span>@endunless</h3>
                                @include('livewire.whatsapp.partials.texte-sms', ['champ' => "sms.{$m->code}", 'titre' => $m->titre])
                                <details class="mt-2 text-xs text-gray-500">
                                    <summary class="cursor-pointer hover:text-qp-800">Voir le texte WhatsApp</summary>
                                    <p class="mt-1 whitespace-pre-line rounded bg-gray-50 p-2" dir="auto">{{ $m->texte }}</p>
                                </details>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les textes SMS</button>
        </form>
    @endif

    {{-- ───────────── E-mail ───────────── --}}
    @if ($onglet === 'email')
        <p class="mb-4 text-sm text-gray-600"><i class="bi bi-info-circle"></i> Ces modèles se choisissent dans <b>E-mails → Écrire un e-mail</b> ; le texte reste modifiable avant l'envoi.
            Variables : @foreach ($variablesEmail as $v => $l)<code title="{{ $l }}">{{ '{'.$v.'}' }}</code>@if (! $loop->last) @endif @endforeach</p>
        @if ($emails)
            <form wire:submit="enregistrerEmails" class="mb-8 space-y-4">
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($emails as $id => $m)
                        <div wire:key="email-{{ $id }}" class="qp-carte space-y-3 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <input wire:model="emails.{{ $id }}.titre" aria-label="Nom du modèle" class="qp-champ font-bold" maxlength="100">
                                <label class="inline-flex shrink-0 items-center gap-1.5 text-sm"><input type="checkbox" wire:model="emails.{{ $id }}.actif" class="size-4 rounded border-gray-300 text-qp-700"> Actif</label>
                                <button type="button" wire:click="supprimerEmail({{ $id }})" wire:confirm="Supprimer le modèle « {{ $m['titre'] }} » ?" class="shrink-0 text-gray-400 hover:text-red-600" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </div>
                            @error("emails.$id.titre") <p class="qp-erreur">{{ $message }}</p> @enderror
                            <div>
                                <label class="qp-label" for="e-sujet-{{ $id }}">Sujet</label>
                                <input id="e-sujet-{{ $id }}" wire:model="emails.{{ $id }}.sujet" class="qp-champ" maxlength="200">
                                @error("emails.$id.sujet") <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="qp-label" for="e-msg-{{ $id }}">Message</label>
                                <textarea id="e-msg-{{ $id }}" wire:model="emails.{{ $id }}.message" rows="9" dir="auto" class="qp-champ text-sm"></textarea>
                                @error("emails.$id.message") <p class="qp-erreur">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> Enregistrer les modèles</button>
            </form>
        @endif

        <form wire:submit="ajouterEmail" class="qp-carte max-w-3xl space-y-3 border-dashed p-4">
            <h2 class="font-bold text-qp-900"><i class="bi bi-plus-circle"></i> Nouveau modèle d'e-mail</h2>
            <div>
                <label class="qp-label" for="n-titre">Nom du modèle</label>
                <input id="n-titre" wire:model="nouvelEmail.titre" class="qp-champ" maxlength="100" placeholder="Ex. Relance après visite">
                @error('nouvelEmail.titre') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="qp-label" for="n-sujet">Sujet</label>
                <input id="n-sujet" wire:model="nouvelEmail.sujet" class="qp-champ" maxlength="200">
                @error('nouvelEmail.sujet') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="qp-label" for="n-msg">Message</label>
                <textarea id="n-msg" wire:model="nouvelEmail.message" rows="7" dir="auto" class="qp-champ text-sm" placeholder="Bonjour {client}, …"></textarea>
                @error('nouvelEmail.message') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="qp-bouton"><i class="bi bi-plus-lg"></i> Ajouter le modèle</button>
        </form>
    @endif
</div>
