<?php

namespace App\Livewire\Partenaire;

use App\Models\Chanteur;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use App\Services\Lieux\LieuxService;
use App\Services\Limousine\Course;
use App\Services\Messages\MessagesClientsService;
use App\Services\Troupe\ProgrammeScene;
use App\Support\DetailsService;
use App\Support\Permissions;
use App\Support\TrajetLimousine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Espace d'un partenaire (troupe, chauffeur de la limousine, photographe, artiste) : même écran que
 * l'ancienne application (index.php, partie « mode partenaire »), aux couleurs de la nouvelle.
 *  - À venir / Passé : les fêtes du service, en cartes (date, couple, heure, salle, détails) ;
 *  - recherche d'une date (passée ou à venir) ;
 *  - Stat (troupe, photographe) : fêtes par nombre de musiciens ou par pack, par année ;
 *  - limousine : course du jour en direct (carte, itinéraire, position du client : CourseLimousine),
 *    trajet avec liens Maps, position GPS enregistrée par le chauffeur sur place.
 * Pas de lien vers la fiche (modifiable) : le partenaire consulte seulement.
 */
#[Layout('layouts.partenaire')]
class Espace extends Component
{
    public const AVEC_STAT = ['troupe', 'photographe'];

    #[Locked]
    public string $service = '';

    #[Url]
    public string $vue = 'avenir';

    #[Url]
    public string $date = '';

    #[Url]
    public string $annee = 'tout';

    public function mount(string $service): void
    {
        abort_unless(in_array($service, Permissions::SERVICES_PARTENAIRES, true) && $this->moi()->peutVoir($service), 403);
        $this->service = $service;
        if (! in_array($this->vue, ['avenir', 'passe', 'stat'], true) || ($this->vue === 'stat' && ! $this->avecStat())) {
            $this->vue = 'avenir';
        }
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    public function avecStat(): bool
    {
        return in_array($this->service, self::AVEC_STAT, true);
    }

    public function choisirVue(string $vue): void
    {
        if (in_array($vue, ['avenir', 'passe'], true) || ($vue === 'stat' && $this->avecStat())) {
            $this->vue = $vue;
            $this->date = '';
        }
    }

    public function effacerDate(): void
    {
        $this->date = '';
    }

    public function choisirAnnee(string $annee): void
    {
        $this->annee = $annee;
        $this->vue = 'stat';
    }

    /** Date cherchée valide (AAAA-MM-JJ), sinon null. */
    #[Computed]
    public function dateCherchee(): ?Carbon
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->date, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[1] < 2000) {
            return null;
        }

        return Carbon::parse($this->date)->startOfDay();
    }

    /** Les cartes sont grisées pour une fête passée. */
    public function passe(): bool
    {
        return $this->dateCherchee ? $this->dateCherchee->lt(today()) : $this->vue === 'passe';
    }

    /** @return Collection<int, Reservation> */
    #[Computed]
    public function fetes(): Collection
    {
        $requete = Reservation::query()->deType($this->service)->actives()->with(['salle', 'contratSalle.salle']);
        if ($jour = $this->dateCherchee) {
            $requete->whereDate('date_reservation', $jour)->orderBy('heure_debut');
        } elseif ($this->vue === 'passe') {
            $requete->whereDate('date_reservation', '<', today())->orderByDesc('date_reservation')->orderByDesc('heure_debut');
        } else {
            // aujourd'hui : dans « Événement du jour », en haut de la page
            $requete->whereDate('date_reservation', '>', today())->orderBy('date_reservation')->orderBy('heure_debut');
        }

        return $this->avecExtras($requete->get());
    }

    /**
     * Événement(s) du jour, toujours affichés en haut ; sinon le prochain.
     *
     * @return Collection<int, Reservation>
     */
    #[Computed]
    public function duJour(): Collection
    {
        return $this->avecExtras(Reservation::query()->deType($this->service)->actives()->with(['salle', 'contratSalle.salle'])
            ->whereDate('date_reservation', today())->orderBy('heure_debut')->get());
    }

    /**
     * Demandes importantes du couple marquées pour ce service, par réservation (événement du jour + planning affiché).
     *
     * @return Collection<int, Collection<int, MessageClient>>
     */
    /**
     * Troupe : programme de scène de chaque soirée (heures de passage, pauses), par réservation.
     *
     * @return Collection<int, Collection<int, object>>
     */
    #[Computed]
    public function programmes(): Collection
    {
        return $this->service === 'troupe' ? app(ProgrammeScene::class)->pour($this->duJour->concat($this->fetes)->pluck('id')) : collect();
    }

    /** Le programme vient d'être enregistré dans la fenêtre : on rafraîchit les cartes. */
    #[On('programme-enregistre')]
    public function programmeEnregistre(): void
    {
        unset($this->programmes);
    }

    #[Computed]
    public function demandes(): Collection
    {
        return app(MessagesClientsService::class)->pourService($this->duJour->concat($this->fetes), $this->service);
    }

    /** Jours couverts par les « Notes importantes » de l'accueil. */
    public const JOURS_NOTES = 60;

    /**
     * Accueil : notes importantes des couples pour ce service, sur les prochaines fêtes (aujourd'hui compris).
     *
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function notesImportantes(): Collection
    {
        $fetes = Reservation::query()->deType($this->service)->actives()->with(['salle', 'contratSalle.salle'])
            ->whereDate('date_reservation', '>=', today())->whereDate('date_reservation', '<=', today()->addDays(self::JOURS_NOTES))->get();

        return app(MessagesClientsService::class)->notesDuService($fetes, $this->service,
            fn (Reservation $r) => route('partenaire.espace', ['service' => $this->service, 'date' => $r->date_reservation->toDateString()]));
    }

    #[Computed]
    public function prochain(): ?Reservation
    {
        $r = Reservation::query()->deType($this->service)->actives()->with(['salle', 'contratSalle.salle'])
            ->whereDate('date_reservation', '>', today())->orderBy('date_reservation')->orderBy('heure_debut')->first();

        return $r ? $this->avecExtras(collect([$r]))->first() : null;
    }

    /**
     * Troupe : les chanteurs (avec leur photo), en bandeau.
     *
     * @return Collection<int, Chanteur>
     */
    #[Computed]
    public function chanteurs(): Collection
    {
        return $this->service === 'troupe' ? Chanteur::query()->tries()->get() : collect();
    }

    /**
     * @param  Collection<int, Reservation>  $fetes
     * @return Collection<int, Reservation>
     */
    private function avecExtras(Collection $fetes): Collection
    {
        // Troupe : l'artiste réservé sur le même contrat (« Extra : … »).
        if ($this->service === 'troupe' && $fetes->isNotEmpty()) {
            $artistes = Reservation::query()->deType('prestation')->actives()
                ->whereIn('id_contrat_salle', $fetes->pluck('id_contrat_salle')->filter()->unique())
                ->get()->mapWithKeys(fn (Reservation $p) => [$p->id_contrat_salle => DetailsService::depuis($p)->artiste]);
            $fetes->each(fn (Reservation $r) => $r->setAttribute('extra_artiste', $r->id_contrat_salle ? ($artistes[$r->id_contrat_salle] ?? '') : ''));
        }

        return $fetes;
    }

    /**
     * Limousine : courses d'aujourd'hui (et le retour d'hier après minuit), en tête de la page.
     *
     * @return Collection<int, Reservation>
     */
    #[Computed]
    public function coursesDuJour(): Collection
    {
        return $this->service === 'limousine' ? Course::duJour() : collect();
    }

    /** @return list<int> */
    #[Computed]
    public function annees(): array
    {
        return Reservation::query()->deType($this->service)->actives()->whereNotNull('date_reservation')
            ->pluck('date_reservation')->map(fn ($d) => (int) Carbon::parse($d)->year)
            ->unique()->sortDesc()->values()->all();
    }

    /** Stat : fêtes par nombre de musiciens (troupe) ou par pack (photographe), annulées non comptées. */
    #[Computed]
    public function stat(): array
    {
        $annee = in_array((int) $this->annee, $this->annees, true) ? (int) $this->annee : null;
        $requete = Reservation::query()->deType($this->service)->actives();
        if ($annee) {
            $requete->whereYear('date_reservation', $annee);
        }
        $groupes = [];
        foreach ($requete->get(['id', 'type_service', 'options_choisies', 'prix_total', 'reste']) as $r) {
            $d = DetailsService::depuis($r);
            if ($this->service === 'troupe') {
                $n = (int) $d->musiciens;
                [$cle, $nom] = [sprintf('%03d', $n), $n > 0 ? $n.' musiciens' : 'Non précisé'];
            } else {
                $nom = trim((string) preg_replace('/\s+/u', ' ', $d->pack)) ?: 'Non précisé';
                $cle = mb_strtolower($nom);
            }
            $groupes[$cle] ??= ['nom' => $nom, 'nb' => 0, 'total' => 0.0, 'reste' => 0.0];
            $groupes[$cle]['nb']++;
            $groupes[$cle]['total'] += (float) $r->prix_total;
            $groupes[$cle]['reste'] += max(0, (float) $r->reste);
        }
        if ($this->service === 'troupe') {
            ksort($groupes);
        } else {
            uasort($groupes, fn ($a, $b) => $b['nb'] <=> $a['nb'] ?: strcmp($a['nom'], $b['nom']));
        }

        return ['annee' => $annee, 'groupes' => array_values($groupes)];
    }

    /**
     * Chauffeur sur place : sa position GPS devient la localisation de l'étape (ou du retour),
     * et le lieu est gardé pour les prochains trajets.
     */
    public function enregistrerPosition(int $id, string $cible, int $index, mixed $lat, mixed $lng): void
    {
        abort_unless($this->service === 'limousine', 403);
        $coords = sprintf('%.6f,%.6f', (float) $lat, (float) $lng);
        if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180 || ! TrajetLimousine::coordsValides($coords)) {
            $this->dispatch('position-refusee');

            return;
        }

        $r = Reservation::query()->deType('limousine')->actives()->findOrFail($id);
        $trajet = TrajetLimousine::depuis($r);
        if ($cible === 'retour' && $trajet->aRetour && $trajet->retour['nom'] !== '') {
            $nom = $trajet->retour['nom'];
            $trajet->retour['coords'] = $coords;
        } elseif ($cible === 'etape' && isset($trajet->etapes[$index]) && $trajet->etapes[$index]['nom'] !== '') {
            $nom = $trajet->etapes[$index]['nom'];
            $trajet->etapes[$index]['coords'] = $coords;
        } else {
            return;
        }

        $r->update(['options_choisies' => $trajet->json()]);
        // la base des lieux ne garde pas les maisons des clients
        $details = $cible === 'retour' ? $trajet->retour : ($trajet->etapes[$index] ?? []);
        LieuxService::garderDepuisTrajet($nom, $coords, $details);
        app(Historique::class)->noter($r, $this->moi(), 'Position GPS du chauffeur', [], [$nom.' : '.$coords]);
        unset($this->fetes);
        $this->dispatch('position-enregistree', nom: $nom);
    }

    public function render()
    {
        return view('livewire.partenaire.espace')->title('Espace '.ucfirst($this->service));
    }
}
