<?php

namespace App\Http\Controllers\ServicesLies;

use App\Http\Controllers\Controller;
use App\Models\Artiste;
use App\Models\PackPhoto;
use App\Models\Reservation;
use App\Support\DetailsService;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Réservations d'une troupe / d'artistes / du photographe pour le calendrier (FullCalendar), période affichée.
 * Titres comme avant : « 21h Zahra / Adel (7) », « 21h Nom de l'artiste », « Nom du pack ».
 * Couleur de l'artiste ou du pack (page Tarifs & artistes). Pas soldé à moins de 30 jours : clignote (pas pour un partenaire).
 */
class EvenementsController extends Controller
{
    public function __invoke(Request $request, string $type): JsonResponse
    {
        $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $debut = CarbonImmutable::parse($request->query('start'))->startOfDay();
        $fin = CarbonImmutable::parse($request->query('end'))->startOfDay();
        abort_if($debut->diffInDays($fin) > 62, 422, 'Période trop longue.');

        $partenaire = $request->user()->estPartenaire();
        $aujourdhui = CarbonImmutable::today();
        $limiteImpaye = $aujourdhui->addDays((int) config('queenpark.salles.jours_delai_paiement'));
        $defaut = config("queenpark.services_lies.$type.couleur");
        $couleurs = (match ($type) {
            'prestation' => Artiste::pluck('couleur', Artiste::COLONNE_NOM),
            'photographe' => PackPhoto::pluck('couleur', PackPhoto::COLONNE_NOM),
            default => collect(),
        })->mapWithKeys(fn ($c, $nom) => [mb_strtolower(trim($nom)) => $c]);

        $evenements = Reservation::with('contratSalle.salle')
            ->deType($type)->actives()->nonExpirees()
            ->where('date_reservation', '>=', $debut->toDateString())
            ->where('date_reservation', '<', $fin->toDateString())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->get()
            ->map(function (Reservation $r) use ($type, $aujourdhui, $limiteImpaye, $partenaire, $defaut, $couleurs) {
                $d = DetailsService::depuis($r);
                $heure = str_replace(':', 'h', preg_replace('/:00$/', 'h', substr((string) $r->heure_debut, 0, 5)));
                $titre = match ($type) {
                    'troupe' => $heure.' '.($d->chanteurs ? implode(' / ', array_map(fn ($c) => explode(' ', $c)[0], $d->chanteurs)) : 'Troupe')
                        .($d->musiciens ? ' ('.$d->musiciens.')' : ''),
                    'prestation' => $heure.' '.($d->artiste ?: 'Artiste'),
                    default => $d->pack ?: 'Pack',
                };
                $couleur = $couleurs[mb_strtolower($type === 'prestation' ? $d->artiste : $d->pack)] ?? null;
                $maries = $r->noms_maries ?: $r->contratSalle?->noms_maries ?: $r->nom_complet;
                $description = $maries.' · '.$d->lieuAffiche($r->contratSalle);

                $reste = max(0, round((float) $r->prix_total - (float) $r->avance, 3));
                $pre = $r->estPreContrat();
                $impaye = ! $pre && ! $partenaire && $reste > 0 && $r->date_reservation->betweenIncluded($aujourdhui, $limiteImpaye);
                if ($impaye) {
                    $description = '⚠️ Pas encore payé : reste '.Format::montant($reste)."\n".$description;
                }
                if ($pre) {
                    $description = '⏳ Pré-réservation'.($r->date_limite ? ', à payer avant le '.$r->date_limite->format('d/m/Y') : '')."\n".$description;
                }

                return [
                    'id' => $r->id,
                    'title' => ($pre ? '⏳ ' : '').$titre,
                    'start' => $type === 'troupe' ? $r->date_reservation->toDateString().'T'.$r->heure_debut : $r->date_reservation->toDateString(),
                    'allDay' => $type !== 'troupe',
                    'backgroundColor' => $couleur ?: $defaut['fond'],
                    'borderColor' => $couleur ?: $defaut['bord'],
                    'textColor' => $couleur ? self::texteLisible($couleur) : $defaut['texte'],
                    'display' => 'block',
                    'classNames' => $impaye ? ['evt-impaye'] : ($pre ? ['evt-pre'] : []),
                    'extendedProps' => ['description' => $description, 'impaye' => $impaye],
                ];
            });

        return response()->json($evenements);
    }

    /** Noir ou blanc selon la couleur de fond (même règle YIQ qu'avant). */
    private static function texteLisible(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }
        [$r, $g, $b] = array_map('hexdec', str_split(str_pad(substr($hex, 0, 6), 6, '0'), 2));

        return (($r * 299 + $g * 587 + $b * 114) / 1000) >= 128 ? '#000000' : '#ffffff';
    }
}
