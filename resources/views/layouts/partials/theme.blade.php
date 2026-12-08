{{-- 🌗 Thème choisi (Clair / Sombre / Système) appliqué avant l'affichage : pas de flash blanc en mode sombre. --}}
<script>
    (() => {
        const p = localStorage.getItem('qp-theme') || 'system';
        const sombre = p === 'dark' || (p === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', sombre);
    })();
</script>
