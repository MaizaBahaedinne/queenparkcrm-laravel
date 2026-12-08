{{-- Choix de l'année d'un petit tableau du tableau de bord (Alpine : variable « an » de la carte) --}}
<select x-model="an" aria-label="{{ $label }}" class="w-[84px] shrink-0 cursor-pointer rounded-lg border-0 bg-slate-100 py-1 ps-3 text-xs font-medium text-slate-700 transition hover:bg-qp-100 focus:ring-2 focus:ring-qp-200">
    @foreach ($annees as $y)
        <option value="{{ $y }}">{{ $y }}</option>
    @endforeach
</select>
