@props(['valeurs' => [], 'couleur' => '#4b1f5c', 'largeur' => 160, 'hauteur' => 48])
{{-- Petite courbe (tendance) : ligne lissée + dégradé dessous, qui se dessine à l'affichage. --}}
@php
    $v = array_values(array_map('floatval', $valeurs));
    $n = count($v);
    $max = max($v ?: [0]) ?: 1;
    $pts = [];
    foreach ($v as $i => $y) {
        $pts[] = [$n > 1 ? round($i * $largeur / ($n - 1), 1) : 0, round($hauteur - 4 - ($y / $max) * ($hauteur - 10), 1)];
    }
    // Courbe lissée : chaque segment devient une courbe de Bézier (points de contrôle au milieu)
    $d = $pts ? 'M'.$pts[0][0].','.$pts[0][1] : '';
    for ($i = 1; $i < $n; $i++) {
        $mx = round(($pts[$i - 1][0] + $pts[$i][0]) / 2, 1);
        $d .= " C{$mx},{$pts[$i - 1][1]} {$mx},{$pts[$i][1]} {$pts[$i][0]},{$pts[$i][1]}";
    }
    $id = 'courbe-'.substr(md5($d.$couleur), 0, 8);
@endphp
@if ($n > 1)
    <svg {{ $attributes->merge(['class' => 'overflow-visible']) }} viewBox="0 0 {{ $largeur }} {{ $hauteur }}" width="{{ $largeur }}" height="{{ $hauteur }}" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $id }}" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0%" stop-color="{{ $couleur }}" stop-opacity=".28" />
                <stop offset="100%" stop-color="{{ $couleur }}" stop-opacity="0" />
            </linearGradient>
        </defs>
        <path d="{{ $d }} L{{ $largeur }},{{ $hauteur }} L0,{{ $hauteur }} Z" fill="url(#{{ $id }})" class="animate-[qp-apparition_.8s_ease-out_backwards]" />
        <path d="{{ $d }}" fill="none" stroke="{{ $couleur }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
            pathLength="1" stroke-dasharray="1" stroke-dashoffset="1" class="animate-[qp-trace_1.2s_ease-out_forwards]" />
    </svg>
@endif
