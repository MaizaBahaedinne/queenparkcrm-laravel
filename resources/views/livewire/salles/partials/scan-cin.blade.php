{{-- 📱 Scan de la pièce d'identité avec un téléphone (formulaire de contrat seulement) --}}
<div class="mb-4 rounded-xl border border-dashed border-qp-300 bg-qp-50/60 p-4">
    @if ($jetonScan)
        <div wire:poll.2s="verifierScanCin" class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
            <div x-data="qrCode(@js(route('scan-cin', $jetonScan)))" wire:key="qr-{{ $jetonScan }}" x-html="svg"
                 class="size-44 shrink-0 rounded-lg bg-white p-1 shadow-sm [&_svg]:size-full" role="img" aria-label="QR code à scanner avec le téléphone"></div>
            <div class="flex-1 text-sm">
                <p class="font-semibold text-qp-900"><i class="bi bi-phone"></i> Scannez ce QR code avec l'appareil photo du téléphone</p>
                <ol class="mt-2 list-decimal space-y-1 ps-5 text-gray-700">
                    <li>La page s'ouvre sur le téléphone, avec la caméra.</li>
                    <li>Filmez le <b>recto</b> puis le <b>verso</b> de la pièce : la lecture est automatique.</li>
                    <li>Vérifiez sur le téléphone, puis « Envoyer au PC » : les champs ci-dessous se remplissent.</li>
                </ol>
                <p class="mt-3 text-xs font-semibold" aria-live="polite">
                    @if ($etatScan === 'telephone')
                        <span class="text-emerald-700"><i class="bi bi-broadcast"></i> Téléphone connecté : scan en cours…</span>
                    @else
                        <span class="text-gray-500"><span class="inline-block size-2 animate-pulse rounded-full bg-qp-400"></span> En attente du téléphone · lien valable {{ \App\Services\Clients\ScanCin::MINUTES }} minutes</span>
                    @endif
                </p>
                <button type="button" wire:click="fermerScanCin" class="mt-3 text-xs font-semibold text-gray-600 hover:underline">Fermer</button>
            </div>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-700"><i class="bi bi-person-vcard text-qp-700"></i> Remplir avec la pièce d'identité du client, scannée par téléphone.</p>
            <button type="button" wire:click="ouvrirScanCin" class="qp-bouton py-1.5 text-sm"><i class="bi bi-qr-code-scan"></i> Scanner avec le téléphone</button>
        </div>
        @if ($etatScan === 'expire')
            <p class="mt-2 text-xs text-amber-700"><i class="bi bi-clock-history"></i> Le QR code a expiré : ouvrez-en un nouveau.</p>
        @endif
        @if ($messageScan)
            <p class="mt-2 text-xs font-semibold text-emerald-700"><i class="bi bi-check-circle"></i> {{ $messageScan }}</p>
        @endif
    @endif
</div>
