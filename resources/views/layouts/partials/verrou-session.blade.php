{{-- 🔒 Écran verrouillé : PC resté sans activité (resources/js/verrou-session.js). $verrouilleServeur : page servie pendant le verrou. --}}
@php
    $moi = auth('web')->user();
    $verrouilleServeur ??= false;
@endphp
@if ($moi)
<div x-data="verrouSession(@js([
        'inactivite' => (int) config('queenpark.verrou.inactivite'),
        'delai' => (int) config('queenpark.verrou.delai'),
        'connecteA' => session(\App\Http\Middleware\VerrouSession::CONNECTE_A),
        'verrouilleServeur' => $verrouilleServeur,
        'reste' => (int) ($reste ?? config('queenpark.verrou.delai')),
        'csrf' => csrf_token(),
        'urls' => ['verrouiller' => route('session.verrouiller'), 'deverrouiller' => route('session.deverrouiller'), 'deconnexion' => route('deconnexion'), 'connexion' => route('connexion')],
    ]))" @if (! $verrouilleServeur) x-cloak x-show="verrouille" @endif
    class="fixed inset-0 z-[100] flex items-center justify-center bg-marque-900/70 p-4 backdrop-blur-xl" role="dialog" aria-modal="true" aria-labelledby="titre-verrou">
    <form x-on:submit.prevent="deverrouiller()" class="w-full max-w-sm rounded-2xl bg-surface p-6 text-center shadow-2xl">
        @if ($avatar = $moi->urlAvatarAffiche())
            <img src="{{ $avatar }}" alt="" class="mx-auto size-20 rounded-full object-cover ring-4 ring-qp-100">
        @else
            <span class="mx-auto flex size-20 items-center justify-center rounded-full bg-qp-700 text-2xl font-bold text-white ring-4 ring-qp-100">{{ mb_strtoupper(mb_substr($moi->nom, 0, 1)) }}</span>
        @endif
        <h2 id="titre-verrou" class="mt-3 text-lg font-bold text-qp-900"><i class="bi bi-lock-fill"></i> {{ __('Session verrouillée') }}</h2>
        <p class="text-sm text-gray-500">{{ $moi->nom }} · {{ __('aucune activité depuis :minutes min.', ['minutes' => intdiv((int) config('queenpark.verrou.inactivite'), 60)]) }}</p>

        <p class="mt-4 text-sm text-gray-700">{{ __('Déconnexion dans') }}</p>
        <p class="text-4xl font-bold tabular-nums" :class="reste <= 15 ? 'text-red-600' : 'text-qp-800'" x-text="compteur" aria-live="polite">{{ intdiv((int) ($reste ?? config('queenpark.verrou.delai')), 60) }}:{{ str_pad((string) ((int) ($reste ?? config('queenpark.verrou.delai')) % 60), 2, '0', STR_PAD_LEFT) }}</p>
        <div class="mx-auto mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
            <div class="h-full bg-qp-600 transition-all duration-1000 ease-linear" :style="`width: ${reste / {{ (int) config('queenpark.verrou.delai') }} * 100}%`"></div>
        </div>

        <label for="mot-de-passe-verrou" class="sr-only">{{ __('Mot de passe') }}</label>
        <input id="mot-de-passe-verrou" x-ref="motDePasse" x-model="motDePasse" type="password" autocomplete="current-password" required
            class="qp-champ mt-5 text-center" placeholder="{{ __('Votre mot de passe') }}" :disabled="envoi">
        <p x-cloak x-show="erreur" x-text="erreur" class="mt-2 text-sm font-medium text-red-600" role="alert"></p>
        <button type="submit" class="qp-bouton mt-3 w-full justify-center" :disabled="envoi || !motDePasse">
            <i class="bi bi-unlock-fill"></i> <span x-text="envoi ? @js(__('Vérification…')) : @js(__('Déverrouiller'))">{{ __('Déverrouiller') }}</span>
        </button>
        <button type="button" x-on:click="deconnecter()" class="mt-3 text-sm font-semibold text-gray-500 hover:text-red-700 hover:underline">
            {{ __('Ce n\'est pas moi · se déconnecter') }}
        </button>
    </form>
</div>
@endif
