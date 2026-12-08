{{-- Choix de l'année d'un petit tableau du tableau de bord (Alpine : variable « an » de la carte) --}}
<select x-model="an" aria-label="{{ $label }}" class="w-24 cursor-pointer rounded-lg border-0 bg-white py-1 text-sm font-bold text-gray-900 shadow-sm">
    @foreach ($annees as $y)
        <option value="{{ $y }}">{{ $y }}</option>
    @endforeach
</select>
