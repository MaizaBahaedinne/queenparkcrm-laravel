@php
    $i = $this->invitation;
    $lien = $i?->lien($invite);
    $noms = $i ? $i->prenom_1.($i->prenom_2 !== '' ? ' & '.$i->prenom_2 : '') : '';
    $texte = $i ? 'Nous avons la joie de vous inviter à notre mariage 💍 '.$noms.' — '.$lien : '';
    $partages = $i ? [
        ['Facebook', 'bi-facebook', 'bg-[#1877F2]', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($lien)],
        ['Messenger', 'bi-messenger', 'bg-[#0084FF]', 'fb-messenger://share/?link='.rawurlencode($lien)],
        ['WhatsApp', 'bi-whatsapp', 'bg-[#25D366]', 'https://wa.me/?text='.rawurlencode($texte)],
        ['Telegram', 'bi-telegram', 'bg-[#229ED9]', 'https://t.me/share/url?url='.rawurlencode($lien).'&text='.rawurlencode('Invitation au mariage '.$noms)],
        ['E-mail', 'bi-envelope-fill', 'bg-gray-700', 'mailto:?subject='.rawurlencode('Invitation au mariage '.$noms).'&body='.rawurlencode($texte)],
    ] : [];
@endphp
<div class="space-y-6" x-data="{
        copie: false,
        async copier(t) { try { await navigator.clipboard.writeText(t); } catch (e) { const z = document.createElement('textarea'); z.value = t; document.body.append(z); z.select(); document.execCommand('copy'); z.remove(); } this.copie = true; setTimeout(() => this.copie = false, 2500); },
        async partager(titre, texte, url) { if (navigator.share) { try { await navigator.share({ title: titre, text: texte, url }); } catch (e) {} } else { this.copier(url); } },
    }">
    @include('livewire.client.partials.choix-contrat', ['titre' => 'Mes invitations', 'icone' => 'bi-envelope-heart'])

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    @if (! $i)
        <div class="qp-carte p-8 text-center text-gray-500">
            <i class="bi bi-envelope-heart mb-2 block text-4xl text-gray-300"></i>
            La carte d'invitation concerne un contrat de salle. Choisissez un contrat de salle ci-dessus.
        </div>
    @else
        <section class="qp-carte overflow-hidden">
            <div class="bg-marque-800 px-6 py-5 text-white">
                <p class="text-xs font-semibold tracking-widest text-marque-200 uppercase">Votre carte en ligne</p>
                <p class="mt-1 text-2xl font-bold">{{ $noms }}</p>
                <p class="text-sm text-marque-100">{{ ucfirst($i->reservation->date_reservation->locale('fr')->isoFormat('dddd D MMMM YYYY')) }} · {{ $i->reservation->salle?->nom ? 'Salle '.$i->reservation->salle->nom : 'Queen Park' }}</p>
                <p class="mt-2 text-xs text-marque-200"><i class="bi bi-eye"></i> Ouverte {{ $i->vues }} fois · la date, l'heure, la salle et le programme viennent de votre contrat et de « Préparer mon mariage ».</p>
            </div>
            <div class="space-y-5 p-6">
                @unless ($i->actif)
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900"><i class="bi bi-eye-slash"></i> Votre carte est hors ligne : le lien ne s'ouvre pas.</p>
                @endunless

                <div>
                    <label for="invite" class="qp-label">Pour qui ? <span class="font-normal text-gray-500">(facultatif : « Cher(e) Sami et famille »)</span></label>
                    <input wire:model.live.debounce.300ms="invite" id="invite" maxlength="60" class="qp-champ" placeholder="Nom de l'invité, ou laissez vide pour tout le monde">
                </div>

                <div>
                    <label for="lien" class="qp-label">Lien de l'invitation</label>
                    <div class="flex gap-2">
                        <input id="lien" readonly value="{{ $lien }}" class="qp-champ font-mono text-xs" x-on:focus="$el.select()">
                        <button type="button" class="qp-bouton shrink-0" x-on:click="copier(@js($lien)); $wire.envoyee('Copier')">
                            <i class="bi" x-bind:class="copie ? 'bi-check2' : 'bi-copy'"></i> <span x-text="copie ? 'Copié' : 'Copier'"></span>
                        </button>
                    </div>
                </div>

                <div>
                    <p class="qp-label">Envoyer</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button type="button" x-on:click="partager(@js('Invitation au mariage '.$noms), @js('Nous avons la joie de vous inviter à notre mariage 💍'), @js($lien)); $wire.envoyee('Partage du téléphone')"
                                class="col-span-2 flex items-center justify-center gap-2 rounded-xl bg-marque-700 px-3 py-2.5 font-semibold text-white hover:bg-marque-800 sm:col-span-4">
                            <i class="bi bi-share-fill"></i> Partager (Instagram, TikTok, Snapchat… depuis le téléphone)
                        </button>
                        @foreach ($partages as [$nom, $icone, $couleur, $url])
                            <a href="{{ $url }}" target="_blank" rel="noopener" x-on:click="$wire.envoyee(@js($nom))" class="{{ $couleur }} flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 font-semibold text-white hover:opacity-90"><i class="bi {{ $icone }}"></i> {{ $nom }}</a>
                        @endforeach
                        <button type="button" x-on:click="copier(@js($lien)); $wire.envoyee('Instagram'); window.open('https://www.instagram.com/direct/inbox/', '_blank')" class="flex items-center justify-center gap-2 rounded-xl bg-linear-to-r from-[#F58529] via-[#DD2A7B] to-[#8134AF] px-3 py-2.5 font-semibold text-white hover:opacity-90"><i class="bi bi-instagram"></i> Instagram</button>
                        <button type="button" x-on:click="copier(@js($lien)); $wire.envoyee('TikTok'); window.open('https://www.tiktok.com/messages', '_blank')" class="flex items-center justify-center gap-2 rounded-xl bg-black px-3 py-2.5 font-semibold text-white hover:opacity-90"><i class="bi bi-tiktok"></i> TikTok</button>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Instagram et TikTok n'acceptent pas de lien tout prêt : le lien est copié, collez-le dans votre message (ou dans votre bio / story).</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ $lien }}" target="_blank" rel="noopener" class="qp-bouton-clair"><i class="bi bi-eye"></i> Voir ma carte</a>
                    <button type="button" wire:click="nouveauLien" wire:confirm="Créer un nouveau lien ? L'ancien ne marchera plus, même pour les invités qui l'ont déjà reçu." class="qp-bouton-clair"><i class="bi bi-arrow-repeat"></i> Nouveau lien</button>
                    <button type="button" wire:click="activer({{ $i->actif ? 'false' : 'true' }})" class="qp-bouton-clair {{ $i->actif ? 'text-red-700' : '' }}"><i class="bi {{ $i->actif ? 'bi-eye-slash' : 'bi-eye' }}"></i> {{ $i->actif ? 'Mettre hors ligne' : 'Remettre en ligne' }}</button>
                </div>
            </div>
        </section>

        <form wire:submit="enregistrer" class="qp-carte space-y-4 p-6">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-pencil me-1"></i> Les prénoms sur la carte</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="prenom_1" class="qp-label">Premier prénom</label>
                    <input wire:model="prenom_1" id="prenom_1" maxlength="60" class="qp-champ">
                    @error('prenom_1') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="prenom_2" class="qp-label">Second prénom</label>
                    <input wire:model="prenom_2" id="prenom_2" maxlength="60" class="qp-champ">
                    @error('prenom_2') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex justify-end"><button type="submit" class="qp-bouton" wire:loading.attr="disabled"><i class="bi bi-check2"></i> Enregistrer</button></div>
        </form>
    @endif
</div>
