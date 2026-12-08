<div class="qp-carte mx-auto mt-10 max-w-xl p-8 text-center">
    <span class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-qp-50 text-3xl text-qp-700">
        <i class="bi {{ $icone }}"></i>
    </span>
    <h1 class="mt-5 text-xl font-bold text-qp-900">{{ $label }}</h1>
    <p class="mt-2 text-gray-600">
        Ce module est en cours de migration vers la nouvelle version.
        En attendant, il reste disponible dans l'ancienne application.
    </p>
    <a href="{{ $lienAncien }}" class="qp-bouton mt-6" target="_blank" rel="noopener">
        <i class="bi bi-box-arrow-up-right"></i> Ouvrir dans l'ancienne version
    </a>
</div>
