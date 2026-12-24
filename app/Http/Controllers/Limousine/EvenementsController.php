<?php

namespace App\Http\Controllers\Limousine;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Support\Format;
use App\Support\TrajetLimousine;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Courses de la limousine pour le calendrier (format FullCalendar), période affichée seulement.
 * Titre comme avant : « 15h Porsche Cayenne (Ahmed & Sarra) ». Pas soldé à moins de 30 jours : clignote.
 * Un compte partenaire (chauffeur) voit les courses et le trajet, sans les montants.
 */
class EvenementsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['start' => 'required|date', 'end' => 'required|date|after:start']);
        $debut = CarbonImmutable::parse($request->query('start'))->startOfDay();
        $fin = CarbonImmutable::parse($request->query('end'))->startOfDay();
        abort_if($debut->diffInDays($fin) > 62, 422, 'Période trop longue.');

        $partenaire = $request->user()->estPartenaire();
        $aujourdhui = CarbonImmutable::today();
        $limiteImpaye = $aujourdhui->addDays((int) config('queenpark.salles.jours_delai_paiement'));

        $evenements = Reservation::with('contratSalle.salle')
            ->deType('limousine')->actives()->nonExpirees()
            ->where('date_reservation', '>=', $debut->toDateString())
            ->where('date_reservation', '<', $fin->toDateString())
            ->orderBy('date_reservation')->orderBy('heure_debut')
            ->get()
            ->map(function (Reservation $r) use ($aujourdhui, $limiteImpaye, $partenaire) {
                $t = TrajetLimousine::depuis($r);
                $maries = $r->noms_maries ?: $r->contratSalle?->noms_maries ?: (trim($r->nom_complet) ?: 'Sans nom');
                $voiture = implode(' ', array_slice(preg_split('/\s+/', trim($t->voiture)) ?: [], 0, 2));
                $description = 'Trajet : '.$t->resume()."\nTél : ".($r->telephone ?: $r->contratSalle?->telephone ?: 'Non renseigné');

                $reste = max(0, round((float) $r->prix_total - (float) $r->avance, 3));
                $pre = $r->estPreContrat();
                $impaye = ! $pre && ! $partenaire && $reste > 0 && $r->date_reservation->betweenIncluded($aujourdhui, $limiteImpaye);
                if ($impaye) {
                    $description = '⚠️ Pas encore payé : reste '.Format::montant($reste)."\n".$description;
                }
                if ($r->estExpress()) {
                    $description = '⚡ Réservation express : à compléter'."\n".$description;
                }
                if ($pre) {
                    $description = '⏳ Pré-réservation'.($r->date_limite ? ', à payer avant le '.$r->date_limite->format('d/m/Y') : '')."\n".$description;
                }

                return [
                    'id' => $r->id,
                    'title' => ($pre ? '⏳ ' : '').($r->estExpress() ? '⚡ ' : '').ltrim(substr((string) $r->heure_debut, 0, 2), '0').'h '.$voiture.' ('.$maries.')',
                    'start' => $r->date_reservation->toDateString().'T'.$r->heure_debut,
                    'backgroundColor' => $r->id_contrat_salle ? '#4b1f5c' : '#475569',
                    'borderColor' => $r->id_contrat_salle ? '#3d184b' : '#334155',
                    'textColor' => '#ffffff',
                    'display' => 'block',
                    'classNames' => $impaye ? ['evt-impaye'] : ($pre ? ['evt-pre'] : []),
                    'extendedProps' => ['description' => $description, 'impaye' => $impaye],
                ];
            });

        return response()->json($evenements);
    }
}
