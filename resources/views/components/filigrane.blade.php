{{-- 👑 Filigrane Queen Park derrière le texte d'un document imprimable (à placer au début de .feuille).
     À l'écran : centré sur la feuille ; à l'impression : centré sur chaque page (répété si le document en fait plusieurs). --}}
<img class="qp-filigrane" src="{{ asset('images/qp_filigrane_vertical.png') }}" alt="" aria-hidden="true">
<style>
    .feuille { position: relative; }
    .feuille > :not(.qp-filigrane) { position: relative; z-index: 1; }
    .qp-filigrane { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); height: 165mm; width: auto; max-width: none;
        opacity: .16; z-index: 0; pointer-events: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    @media print { .qp-filigrane { position: fixed; top: 50%; } }
</style>
