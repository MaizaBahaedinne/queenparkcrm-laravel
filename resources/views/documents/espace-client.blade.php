{{-- Encadré « Votre espace client » avec le QR code d'accès direct (numéro principal) et les codes de chaque numéro.
     $acces : AccesEspaceClient::comptes(), $urlEspace : AccesEspaceClient::url() --}}
@if (($acces ?? collect())->isNotEmpty())
    <div class="espace">
        <div class="qr" data-qr="{{ $acces->first()['compte']->lienDirect() }}" role="img" aria-label="QR code d'accès à l'espace client"></div>
        <div>
            <div class="lbl">Votre espace client</div>
            <div class="grand">Scannez avec l'appareil photo pour y accéder, sans code</div>
            <div class="petit">Contrats, paiements, messages et préparation de votre soirée · {{ preg_replace('#^https?://|/$#', '', $urlEspace) }}<br>
                @foreach ($acces as $a)Tél. {{ $a['compte']->telephoneLisible() }} · code <b>{{ $a['compte']->codeLisible() }}</b>@if (! $loop->last) &nbsp;·&nbsp; @endif @endforeach
            </div>
        </div>
    </div>
@endif
