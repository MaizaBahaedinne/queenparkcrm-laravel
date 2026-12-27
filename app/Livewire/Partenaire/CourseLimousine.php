<?php

namespace App\Livewire\Partenaire;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use App\Services\Limousine\Course;
use App\Support\Telephone;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * 🚘 Course du jour du chauffeur (espace limousine), comme Uber / Bolt : carte plein écran, itinéraire en arabe,
 * heure d'arrivée à chaque point, position du client en direct. La carte n'est jamais redessinée par Livewire :
 * elle lit les données par donnees() / position() / action() (sans rendu).
 */
class CourseLimousine extends Component
{
    #[Locked]
    public int $limoId;

    public function mount(int $limoId): void
    {
        abort_unless($this->moi()?->peutVoir('limousine'), 403);
        abort_unless(Course::duJour()->contains('id', $limoId), 404);
        $this->limoId = $limoId;
        app()->setLocale('ar'); // écran du chauffeur en arabe (lang/ar.json)
    }

    private function moi(): ?Utilisateur
    {
        return Auth::user();
    }

    private function limo(): Reservation
    {
        abort_unless($this->moi()?->peutVoir('limousine'), 403);

        return Reservation::query()->deType('limousine')->actives()->with('contratSalle.salle')->findOrFail($this->limoId);
    }

    #[Renderless]
    public function donnees(Course $course): array
    {
        return $course->tableau($this->limo());
    }

    /** Position du téléphone du chauffeur (toutes les quelques secondes pendant la course). */
    #[Renderless]
    public function position(Course $course, mixed $lat, mixed $lng, mixed $precision = null, mixed $cap = null, mixed $vitesse = null): array
    {
        $r = $this->limo();
        if (is_numeric($lat) && is_numeric($lng)) {
            $nombre = fn ($v) => is_numeric($v) ? (float) $v : null;
            $course->positionChauffeur($r, (float) $lat, (float) $lng, $nombre($precision), $nombre($cap), $nombre($vitesse));
        }

        return $course->tableau($r);
    }

    #[Renderless]
    public function action(Course $course, string $quoi): array
    {
        $r = $this->limo();
        $avant = $course->etat($r)['etape'];
        match ($quoi) {
            'confirmer' => $course->confirmerPoint($r),
            'demarrer' => $course->demarrer($r),
            'arrive' => $course->arrive($r),
            'repartir' => $course->repartir($r),
            'terminer' => $course->terminer($r),
            'reprendre' => $course->reprendre($r),
            default => null,
        };
        $apres = $course->etat($r)['etape'];
        if ($avant !== $apres) {
            $libelle = ['en_route' => 'Course démarrée par le chauffeur', 'termine' => 'Course terminée par le chauffeur', 'preparation' => 'Course remise en préparation'][$apres];
            app(Historique::class)->noter($r, $this->moi(), $libelle);
        }

        return $course->tableau($r);
    }

    /** Lien secret à envoyer au client (WhatsApp) pour qu'il partage sa position. */
    #[Renderless]
    public function lienClient(Course $course): array
    {
        $r = $this->limo();
        $url = route('limousine.partage', $course->jeton($r));
        $message = "Bonjour, c'est le chauffeur de votre limousine Queen Park 🚘\n"
            ."Pour que je vous trouve facilement, partagez votre position en ouvrant ce lien :\n".$url;
        $tel = $this->telephone($r);
        try {
            $wa = $tel ? Telephone::whatsapp($tel) : null;
        } catch (\InvalidArgumentException) {
            $wa = null; // numéro illisible : WhatsApp demandera le contact
        }

        return [
            'url' => $url,
            'whatsapp' => 'https://wa.me/'.($wa ? ltrim($wa, '+') : '').'?text='.rawurlencode($message),
            'sms' => $tel ? 'sms:'.preg_replace('/[^0-9+]/', '', $tel).'?body='.rawurlencode($message) : null,
        ];
    }

    /**
     * Après l'appel : la position partagée par le client devient la localisation du point en cours
     * (une étape ou le retour ; jamais l'arrivée à la salle).
     */
    #[Renderless]
    public function utiliserPositionClient(Course $course): array
    {
        $r = $this->limo();
        $t = $course->tableau($r);
        $p = $t['points'][$t['courant']] ?? null;
        $c = $t['client'];
        if (! $p || ! $c || ! in_array($p['cible'], ['etape', 'retour'], true)) {
            return $t + ['message' => __('Aucune position du client à utiliser.')];
        }
        $coords = sprintf('%.6f,%.6f', $c['lat'], $c['lng']);
        $trajet = TrajetLimousine::depuis($r);
        if ($p['cible'] === 'retour') {
            $trajet->retour['coords'] = $coords;
        } else {
            $trajet->etapes[$p['index']]['coords'] = $coords;
        }
        $r->update(['options_choisies' => $trajet->json()]);
        app(Historique::class)->noter($r, $this->moi(), 'Point placé à la position du client', [], [$p['nom'].' : '.$coords]);

        return $course->tableau($r->fresh()) + ['message' => __('Point « :nom » placé à la position du client.', ['nom' => $p['nom']])];
    }

    private function telephone(Reservation $r): ?string
    {
        $tel = trim((string) ($r->telephone ?: $r->contratSalle?->telephone));

        return $tel !== '' ? (Telephone::decouper($tel)[0] ?: $tel) : null;
    }

    public function render(Course $course)
    {
        $r = $this->limo();
        $contrat = $r->contratSalle;
        $tel = $this->telephone($r);

        return view('livewire.partenaire.course-limousine', [
            'r' => $r,
            'couple' => $r->noms_maries ?: ($contrat?->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: __('Client'))),
            'telephone' => $tel,
            'lienTel' => $tel ? 'tel:'.preg_replace('/[^0-9+]/', '', $tel) : null,
            'trajet' => TrajetLimousine::depuis($r),
            'initial' => $course->tableau($r),
        ]);
    }
}
