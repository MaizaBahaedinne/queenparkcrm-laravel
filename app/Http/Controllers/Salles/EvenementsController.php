<?php

namespace App\Http\Controllers\Salles;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Support\CouleursSalles;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Événements du calendrier des salles (format FullCalendar), pour la période affichée seulement.
 *  - pré-contrat : fond sombre, bord à la couleur de la salle, « ⏳ » devant le titre
 *  - contrat pas soldé à moins de 30 jours : clignote (classe evt-impaye)
 */
class EvenementsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $debut = CarbonImmutable::parse($request->query('start'))->startOfDay();
        $fin = CarbonImmutable::parse($request->query('end'))->startOfDay();
        abort_if($debut->diffInDays($fin) > 62, 422, 'Période trop longue.');

        $aujourdhui = CarbonImmutable::today();
        $limiteImpaye = $aujourdhui->addDays((int) config('queenpark.salles.jours_delai_paiement'));

        $evenements = Reservation::with('salle')
            ->deType('salle')->actives()->nonExpirees()
            ->where('date_reservation', '>=', $debut->toDateString())
            ->where('date_reservation', '<', $fin->toDateString())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->get()
            ->map(function (Reservation $r) use ($aujourdhui, $limiteImpaye) {
                $couleur = CouleursSalles::pour($r->salle?->nom);
                $pre = $r->estPreContrat();
                $titre = $couleur['lettre'].' · '.substr((string) $r->heure_debut, 0, 2).'h '.($r->noms_maries ?: 'Sans nom');
                $description = 'Tél : '.($r->telephone ?: 'Non renseigné');

                $reste = max(0, round((float) $r->prix_total - (float) $r->avance, 3));
                $impaye = ! $pre && $reste > 0 && $r->date_reservation->betweenIncluded($aujourdhui, $limiteImpaye);
                if ($impaye) {
                    $jours = (int) $aujourdhui->diffInDays($r->date_reservation);
                    $description = '⚠️ Pas encore payé : reste '.Format::montant($reste)." (J-{$jours})\n".$description;
                }

                return [
                    'id' => $r->id,
                    'title' => ($pre ? '⏳ ' : '').$titre,
                    'start' => $r->date_reservation->toDateString().'T'.$r->heure_debut,
                    'end' => $r->date_reservation->toDateString().'T'.$r->heure_fin,
                    'backgroundColor' => $pre ? '#1e293b' : $couleur['fond'],
                    'borderColor' => $couleur['bord'],
                    'textColor' => $pre ? '#ffffff' : $couleur['texte'],
                    'display' => 'block',
                    'classNames' => $impaye ? ['evt-impaye'] : [],
                    'extendedProps' => [
                        'description' => $description,
                        'salle' => $r->salle?->nom,
                        'type_contrat' => $r->type_contrat,
                        'impaye' => $impaye,
                    ],
                ];
            });

        return response()->json($evenements);
    }
}
