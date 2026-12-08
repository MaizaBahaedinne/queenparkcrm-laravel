@php
    use App\Services\Equipe\PersonnelService;
    use App\Services\EspaceClient\EspaceClientService;
    $c = $this->contrat;
@endphp
<div class="space-y-6">
    <a href="{{ route('client.accueil') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Mon contrat</a>

    <header class="text-center">
        <h1 class="text-3xl font-bold text-qp-800">{{ $c->noms_maries ?: $c->nom_complet }}</h1>
        <p class="mt-1 font-semibold text-gray-600">{{ $c->salle?->nom ?? 'Queen Park' }} · {{ $c->date_reservation->format('d/m/Y') }}</p>
    </header>

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-people-fill me-1"></i> L'équipe à votre service</h2>
        @if ($equipe->isEmpty())
            <p class="mt-2 text-sm text-gray-500">L'équipe sera affichée ici dès qu'elle est choisie.</p>
        @else
            <ul class="mt-4 flex flex-wrap justify-center gap-5">
                @foreach ($equipe as $s)
                    @php $photo = PersonnelService::urlPhoto($s->photo); @endphp
                    <li class="w-24 text-center">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" class="mx-auto size-20 rounded-full border-4 border-qp-100 object-cover">
                        @else
                            <span class="mx-auto flex size-20 items-center justify-center rounded-full bg-qp-100 text-2xl font-bold text-qp-700">{{ mb_strtoupper(mb_substr($s->nom, 0, 1)) }}</span>
                        @endif
                        <p class="mt-1.5 text-sm font-semibold capitalize">{{ $s->nom }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="qp-carte p-6">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-box-seam me-1"></i> Entrées reçues <span class="font-normal text-gray-500" dir="rtl" lang="ar">(السلع التي وصلت)</span></h2>
        @if ($entrees->isEmpty())
            <p class="mt-2 text-sm text-gray-500">Aucune entrée enregistrée pour le moment.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="border-b border-gray-200 text-left text-xs text-gray-500"><th class="py-2">Nature</th><th class="py-2 text-center">Quantité</th><th class="py-2">Moment</th><th class="py-2 text-right">Reçu</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($entrees as $e)
                            <tr><td class="py-2 font-semibold">{{ $e->nature }}</td><td class="py-2 text-center font-semibold">{{ $e->quantite }}</td><td class="py-2">{{ $e->moment }}</td>
                                <td class="py-2 text-right text-xs whitespace-nowrap text-gray-500">{{ $e->date_ajout ? \Illuminate\Support\Carbon::parse($e->date_ajout)->format('d/m H:i') : '' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="qp-carte p-6" id="avis">
        <h2 class="font-semibold text-qp-900"><i class="bi bi-star-fill me-1 text-amber-500"></i> Votre avis <span class="font-normal text-gray-500" dir="rtl" lang="ar">(تقييمكم)</span></h2>
        @if (! $finie)
            <p class="mt-2 text-sm text-gray-500">Après la fin de la soirée, vous pourrez noter la salle et le service ici, et nous envoyer une réclamation.</p>
        @else
            @if (session('succes'))
                <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
            @endif
            <form wire:submit="donnerAvis" class="mt-4 space-y-4">
                @foreach (['noteSalle' => ['La salle', 'القاعة'], 'noteService' => ['Le service', 'الخدمة']] as $champ => [$titre, $ar])
                    <fieldset>
                        <legend class="text-sm font-semibold">{{ $titre }} <span class="font-normal text-gray-500" dir="rtl" lang="ar">({{ $ar }})</span></legend>
                        <div class="mt-1 flex gap-1" role="radiogroup">
                            @for ($n = 1; $n <= 5; $n++)
                                <label class="cursor-pointer rounded-md p-0.5 text-4xl leading-none has-focus-visible:ring-2 has-focus-visible:ring-qp-400 {{ $this->{$champ} >= $n ? 'text-amber-500' : 'text-gray-300 hover:text-amber-300' }}">
                                    <input type="radio" wire:model.live="{{ $champ }}" value="{{ $n }}" class="sr-only" aria-label="{{ $titre }} : {{ $n }} sur 5">★
                                </label>
                            @endfor
                        </div>
                        @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
                <div>
                    <label for="reclamation" class="qp-label">Une réclamation ? <span class="font-normal text-gray-500">(<span dir="rtl" lang="ar">شكوى</span> — facultatif)</span></label>
                    <textarea id="reclamation" wire:model="reclamation" rows="3" maxlength="{{ EspaceClientService::LONGUEUR_RECLAMATION }}" class="qp-champ w-full"></textarea>
                    @error('reclamation') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
                <button type="submit" class="qp-bouton w-full justify-center py-3" wire:loading.attr="disabled"><i class="bi bi-send"></i> Envoyer mon avis</button>
            </form>
        @endif
    </section>

    <section class="qp-carte p-6">
        <div class="flex items-start justify-between gap-3">
            <h2 class="font-semibold text-qp-900"><i class="bi bi-file-earmark-check me-1"></i> Évaluation &amp; Décharge de Responsabilité</h2>
            @if ($evaluation)<a href="{{ route('client.soiree.decharge') }}" target="_blank" class="qp-bouton-clair whitespace-nowrap"><i class="bi bi-printer"></i> Imprimer</a>@endif
        </div>
        @if (! $evaluation)
            <p class="mt-2 text-sm text-gray-500">Ce document est rempli avec vous à la fin de la soirée. Vous le retrouverez ici.</p>
        @else
            <div class="mt-4">
                @include('partials.decharge', ['contrat' => $c, 'evaluation' => $evaluation, 'entrees' => $entrees,
                    'photoUrl' => $evaluation->photo_client ? route('client.soiree.photo') : null])
            </div>
        @endif
    </section>
</div>
