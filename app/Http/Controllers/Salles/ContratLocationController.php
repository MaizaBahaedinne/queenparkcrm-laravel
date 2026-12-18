<?php

namespace App\Http\Controllers\Salles;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\WhatsApp\AccesEspaceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 📄 Contrat de location de salle à imprimer (ancien contrat_location.php) : A4 paysage en 2 parties
 * (les parties, l'événement, le prix | les conditions et les signatures). Disponible dès l'avance minimale.
 */
class ContratLocationController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation)
    {
        // Espace client : le contrôleur du client a déjà vérifié que ce contrat est le sien.
        if (! $request->attributes->get('espace_client')) {
            /** @var Utilisateur $u */
            $u = $request->user();
            abort_unless(! $u->estServeur() && ! $u->estPartenaire() && $u->peutVoirUne(['salle', 'pre_reservation', 'revenu']), 403);
        }
        abort_unless($reservation->type_service === 'salle', 404);
        $r = $reservation->load('salle');

        $minimum = (float) config('queenpark.salles.avance_min_contrat');
        if (round((float) $r->avance, 3) < $minimum) {
            return response()->view('salles.contrat-location-indisponible', ['contrat' => $r, 'minimum' => $minimum], 409);
        }

        $estCuisine = fn (string $o) => mb_stripos($o, 'cuisine') !== false || mb_strpos($o, 'مطبخ') !== false;
        $avecCuisine = collect($r->optionsSalle())->contains($estCuisine);
        // la cuisine : pour le dîner, ouverte dès 9 h le jour de l'événement
        $options = array_map(fn ($o) => $estCuisine($o) ? 'Cuisine pour le dîner · disponible à partir de 9 h le jour de l\'événement' : $o, $r->optionsSalle());
        $signature = $r->date_creation ?? DB::table('historique_modifications')->where('id_reservation', $r->id)->min('date_modification');

        return view('salles.contrat-location', [
            'r' => $r,
            'societe' => config('queenpark.societe'),
            'options' => $options,
            'typeEvenement' => $r->typeEvenement() ?: 'Événement',
            'avecCuisine' => $avecCuisine,
            'serviceSalle' => $avecCuisine ? "7 serveurs + maître de salle" : "6 serveurs + maître de salle + eau pour la soirée",
            'reste' => max(0, round((float) $r->prix_total - (float) $r->avance, 3)),
            'dateLimite' => $r->date_reservation->copy()->subDays(30),
            'reference' => 'QP'.($r->cin ?: '00000000').'/'.($r->numero ?: $r->id).'/'.$r->date_reservation->format('y'),
            'dateSignature' => $signature ? Carbon::parse($signature) : now(),
            'imprimer' => $request->boolean('imprimer'),
            // espace client : l'adresse, et chaque numéro du contrat avec son code d'accès
            'acces' => $r->espace_client_ferme ? collect() : app(AccesEspaceClient::class)->comptes($r),
            'urlEspace' => AccesEspaceClient::url(),
            // verso : site et réseaux sociaux (logos des plateformes)
            'siteWeb' => config('queenpark.vitrine.domaine') ?: 'queenpark.tn',
            'reseaux' => $this->reseaux(config('queenpark.societe')),
        ]);
    }

    /** @return list<array{nom: string, icone: string, couleur: string, compte: string}> */
    private function reseaux(array $societe): array
    {
        $compte = fn (?string $url) => $url ? '@'.ltrim((string) collect(explode('/', (string) parse_url($url, PHP_URL_PATH)))->filter()->last(), '@') : null;
        $tel = (string) ($societe['whatsapp'] ?? '');

        return array_values(array_filter([
            ['nom' => 'Facebook', 'icone' => 'bi-facebook', 'couleur' => '#1877F2', 'compte' => $compte($societe['facebook'] ?? null)],
            ['nom' => 'Instagram', 'icone' => 'bi-instagram', 'couleur' => 'linear-gradient(45deg, #F58529, #DD2A7B 50%, #8134AF)', 'compte' => $compte($societe['instagram'] ?? null)],
            ['nom' => 'TikTok', 'icone' => 'bi-tiktok', 'couleur' => '#111111', 'compte' => $compte($societe['tiktok'] ?? null)],
            ['nom' => 'WhatsApp', 'icone' => 'bi-whatsapp', 'couleur' => '#25D366', 'compte' => $tel !== '' ? '+'.substr($tel, 0, 3).' '.substr($tel, 3, 2).' '.substr($tel, 5, 3).' '.substr($tel, 8) : null],
            ['nom' => 'YouTube', 'icone' => 'bi-youtube', 'couleur' => '#FF0000', 'compte' => $compte($societe['youtube'] ?? null)],
            ['nom' => 'LinkedIn', 'icone' => 'bi-linkedin', 'couleur' => '#0A66C2', 'compte' => $compte($societe['linkedin'] ?? null)],
        ], fn ($r) => $r['compte'] !== null));
    }
}
