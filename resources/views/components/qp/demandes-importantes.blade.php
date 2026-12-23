{{-- Demandes importantes du couple pour ce service (épinglées par l'administration dans la discussion du client). --}}
@props(['demandes', 'titre' => 'Demandes importantes du couple'])
@if ($demandes->isNotEmpty())
    <div {{ $attributes->class('mt-3 rounded-xl border-s-4 border-red-500 bg-red-50 p-3 text-sm dark:bg-red-500/10') }}>
        <p class="flex items-center gap-1.5 text-xs font-bold tracking-wide text-red-800 uppercase"><i class="bi bi-pin-angle-fill"></i> {{ $titre }}</p>
        <ul class="mt-1.5 space-y-1.5">
            @foreach ($demandes as $d)
                <li wire:key="demande-{{ $d->id }}" class="text-gray-800">
                    @if ($d->note_rappel)<b class="text-red-900">{{ $d->note_rappel }}</b>@if (trim((string) $d->message) !== '') · @endif @endif
                    <span class="whitespace-pre-line">{{ \Illuminate\Support\Str::limit(trim((string) $d->message), 300) ?: ($d->note_rappel ? '' : 'Photo / vidéo jointe') }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
