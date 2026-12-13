{{-- 📱 Application installable (PWA). $manifeste : manifest.webmanifest (équipe) ou espace-client.webmanifest (clients). --}}
<link rel="manifest" href="{{ asset($manifeste ?? 'manifest.webmanifest') }}">
<meta name="theme-color" content="#4b1f5c">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Queen Park">
<link rel="apple-touch-icon" href="{{ asset('images/pwa/apple-touch-icon.png') }}">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
    }
</script>
