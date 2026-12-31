<?php

namespace App\Livewire\Salles;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Models\PreparationMariage;
use App\Models\RemiseContrat;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrinePhoto;
use App\Services\Annulations\AnnulationService;
use App\Services\Crm\DossierTelephone;
use App\Services\Factures\FactureService;
use App\Services\JourJ\JourJService;
use App\Services\Paiements\PaiementService;
use App\Services\Salles\ContratSalleService;
use App\Services\Salles\PlanningSoiree;
use App\Support\Format;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;

/**
 * Fiche d'un contrat de salle (cœur de l'ancien voir_contrat.php) :
 * résumé, client, événement, paiements, services liés et historique.
 *
 * Accès en lecture : salle, pre_reservation, revenu ou annulation (comme avant).
 * Modifier le client / l'événement : permission « salle ». Encaisser : « salle » ou « revenu ».
 */
class FicheContrat extends Component
{
    #[Locked]
    public int $contratId;

    /** null | client | evenement */
    public ?string $edition = null;

    public string $montant = '';

    /** Service associé ouvert dans la fenêtre (id), ou aucun. */
    public ?int $serviceOuvert = null;

    /** @var array<string, mixed> */
    public array $client = [];

    /** @var array<int, array{numero: string, nom: string}> */
    public array $telephones = [];

    public string $whatsapp_pays = 'TN';

    public string $whatsapp_numero = '';

    /** @var array<string, mixed> */
    public array $evenement = [];

    public function mount(Reservation $reservation): void
    {
        abort_unless($reservation->type_service === 'salle', 404);
        abort_unless($this->utilisateur()->peutVoirUne(['salle', 'pre_reservation', 'revenu', 'annulation']), 403);
        $this->contratId = $reservation->id;
    }

    /** 📊 Usage de l'espace client par ce client (statistiques). */
    #[Computed]
    public function usageEspace(): ?array
    {
        return $this->utilisateur()->can('statistiques') ? \App\Services\Statistiques\UsageEspaceClient::client($this->contrat->telephone, $this->contrat->id) : null;
    }

    /** Prospects du CRM liés à ce contrat (reliés, ou même numéro de téléphone) : visibles avec l'accès CRM. */
    #[Computed]
    public function prospectsLies()
    {
        if (! $this->utilisateur()->can('crm')) {
            return collect();
        }
        $c = $this->contrat;

        return app(DossierTelephone::class)->prospects(DossierTelephone::numeros($c->telephone, $c->telephone2, $c->telephone3, $c->whatsapp), null, $c->id);
    }

    #[Computed]
    public function contrat(): Reservation
    {
        return Reservation::with([
            'salle',
            'paiements' => fn ($q) => $q->orderByDesc('date_paiement')->orderByDesc('id'),
            'historique' => fn ($q) => $q->orderByDesc('date_modification')->orderByDesc('id'),
            'services' => fn ($q) => $q->orderBy('date_reservation')->orderBy('heure_debut'),
        ])->findOrFail($this->contratId);
    }

    public function peutModifier(): bool
    {
        $c = $this->contrat;

        return ! $c->estAnnulee() && $this->utilisateur()->peutVoir('salle') && ! $this->utilisateur()->estPartenaire();
    }

    /**
     * Services qu'on peut encore ajouter à ce contrat : type => [libellé, icône, url].
     * Limousine et troupe : une seule par contrat ; artistes et photographes : plusieurs.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public function servicesAAjouter(): array
    {
        $c = $this->contrat;
        $u = $this->utilisateur();
        if ($c->estAnnulee() || ! $u->can('gerer')) {
            return [];
        }
        $possibles = ['limousine' => ['la limousine', 'bi-car-front-fill', 'limousine.nouvelle', false]];
        foreach (config('queenpark.services_lies') as $type => $conf) {
            $possibles[$type] = [$type === 'troupe' ? 'la troupe' : ($type === 'prestation' ? 'un artiste' : 'un photographe'), $conf['icone'], "$type.nouveau", $conf['plusieurs_par_contrat']];
        }

        $liste = [];
        foreach ($possibles as $type => [$libelle, $icone, $route, $plusieurs]) {
            $dejaLa = $c->services->contains(fn ($s) => $s->type_service === $type && ! $s->estAnnulee());
            if ($u->peutVoirUne(['salle', $type]) && ($plusieurs || ! $dejaLa)) {
                $liste[$type] = [$libelle, $icone, route($route, ['contrat' => $c->id])];
            }
        }

        return $liste;
    }

    /** Page du service lié (limousine ou autre). */
    public function lienService(Reservation $s): string
    {
        return $s->type_service === 'limousine' ? route('limousine.fiche', $s) : route('services.fiche', $s);
    }

    public function peutEncaisser(): bool
    {
        $c = $this->contrat;

        return ! $c->estAnnulee() && ! $c->estPreContrat() && (float) $c->reste > 0
            && $this->utilisateur()->peutVoirUne(['salle', 'revenu']) && ! $this->utilisateur()->estPartenaire();
    }

    // ── Paiement ───────────────────────────────────────────────────────

    public function encaisser(PaiementService $paiements): void
    {
        abort_unless($this->peutEncaisser(), 403);
        $this->validate(['montant' => ['required', 'numeric', 'gt:0']], [], ['montant' => 'montant']);

        try {
            $p = $paiements->enregistrer($this->contrat, (float) str_replace(',', '.', $this->montant), $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError('montant', $e->getMessage());

            return;
        }

        $this->reset('montant');
        unset($this->contrat);
        session()->flash('succes', 'Paiement de '.Format::montant($p->montant).' enregistré.');
    }

    // ── Modifier le client ─────────────────────────────────────────────

    public function modifierClient(): void
    {
        abort_unless($this->peutModifier(), 403);
        $c = $this->contrat;
        $this->client = [
            'nom_client' => (string) $c->nom_client, 'prenom_client' => (string) $c->prenom_client, 'cin' => (string) $c->cin,
            'date_delivrance' => (string) $c->date_delivrance?->toDateString(), 'adresse' => (string) $c->adresse, 'wilaya' => (string) $c->wilaya,
            'email' => (string) $c->email,
        ];
        foreach ([1 => 'telephone', 2 => 'telephone2', 3 => 'telephone3'] as $i => $champ) {
            [$numero, $nom] = Telephone::decouper($c->{$champ});
            $this->telephones[$i] = ['numero' => $numero, 'nom' => $nom];
        }
        [$this->whatsapp_pays, $this->whatsapp_numero] = Telephone::decouperWhatsapp($c->whatsapp);
        $this->resetErrorBag();
        $this->edition = 'client';
    }

    public function enregistrerClient(ContratSalleService $service): void
    {
        abort_unless($this->peutModifier(), 403);
        $pre = $this->contrat->estPreContrat();
        $d = $this->validate([
            'client.nom_client' => ['required', 'string', 'max:100'],
            'client.prenom_client' => [$pre ? 'nullable' : 'required', 'string', 'max:100'],
            'client.cin' => [$pre ? 'nullable' : 'required', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            'client.date_delivrance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'client.adresse' => ['nullable', 'string', 'max:500'],
            'client.wilaya' => ['nullable', Rule::in(config('queenpark.wilayas'))],
            'client.email' => ['nullable', 'email', 'max:150'],
            'telephones.1.numero' => ['required', 'string', 'max:20'],
            'telephones.1.nom' => ['nullable', 'string', 'max:40'],
            'telephones.2.numero' => ['nullable', 'string', 'max:20'],
            'telephones.2.nom' => ['nullable', 'string', 'max:40'],
            'telephones.3.numero' => ['nullable', 'string', 'max:20'],
            'telephones.3.nom' => ['nullable', 'string', 'max:40'],
            'whatsapp_pays' => ['required', Rule::in(array_column(config('pays'), 0))],
        ], [], ['client.nom_client' => 'nom', 'client.prenom_client' => 'prénom', 'client.cin' => 'CIN', 'client.email' => 'e-mail', 'telephones.1.numero' => 'téléphone 1']);
        $d['client']['email'] = filled($d['client']['email'] ?? null) ? mb_strtolower(trim($d['client']['email'])) : null;

        try {
            $whatsapp = Telephone::whatsapp($this->whatsapp_numero, $this->whatsapp_pays);
        } catch (InvalidArgumentException $e) {
            $this->addError('whatsapp_numero', $e->getMessage());

            return;
        }

        $service->modifierClient($this->contrat, $d['client'] + [
            'telephone' => Telephone::avecNom($this->telephones[1]['numero'], $this->telephones[1]['nom']),
            'telephone2' => Telephone::avecNom($this->telephones[2]['numero'] ?? '', $this->telephones[2]['nom'] ?? ''),
            'telephone3' => Telephone::avecNom($this->telephones[3]['numero'] ?? '', $this->telephones[3]['nom'] ?? ''),
            'whatsapp' => $whatsapp,
        ], $this->utilisateur());

        $this->edition = null;
        unset($this->contrat);
        session()->flash('succes', 'Coordonnées du client enregistrées.');
    }

    // ── Modifier l'événement ───────────────────────────────────────────

    public function modifierEvenement(): void
    {
        abort_unless($this->peutModifier(), 403);
        $c = $this->contrat;
        $this->evenement = [
            'service_id' => $c->service_id, 'date_reservation' => $c->date_reservation->toDateString(),
            'heure_debut' => substr((string) $c->heure_debut, 0, 5), 'heure_fin' => substr((string) $c->heure_fin, 0, 5),
            'type_evenement' => (string) $c->typeEvenement(), 'nombre_invites' => $c->nombre_invites,
            'noms_maries' => (string) $c->noms_maries, 'options' => $c->optionsSalle(),
            'source_client' => (string) $c->source_client, 'prix_total' => (string) (float) $c->prix_total,
        ];
        $this->resetErrorBag();
        $this->edition = 'evenement';
    }

    public function enregistrerEvenement(ContratSalleService $service): void
    {
        abort_unless($this->peutModifier(), 403);
        $max = (int) config('queenpark.salles.invites_max');
        $d = $this->validate([
            'evenement.service_id' => ['required', 'integer', Rule::exists('salles', 'id')],
            'evenement.date_reservation' => ['required', 'date_format:Y-m-d'],
            'evenement.heure_debut' => ['required', 'date_format:H:i'],
            'evenement.heure_fin' => ['required', 'date_format:H:i', 'after:evenement.heure_debut'],
            'evenement.type_evenement' => ['required', 'string', 'max:50'],
            'evenement.nombre_invites' => ['required', 'integer', 'min:1', "max:{$max}"],
            'evenement.noms_maries' => ['required', 'string', 'max:150'],
            'evenement.options' => ['array'],
            'evenement.options.*' => ['string', 'max:100'],
            'evenement.source_client' => ['nullable', 'string', 'max:255'],
            'evenement.prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ], ['evenement.heure_fin.after' => "L'heure de fin doit être après l'heure de début."], [
            'evenement.service_id' => 'salle', 'evenement.date_reservation' => 'date', 'evenement.nombre_invites' => "nombre d'invités",
            'evenement.noms_maries' => 'noms des mariés', 'evenement.prix_total' => 'prix total',
        ])['evenement'];

        try {
            $service->modifierEvenement($this->contrat, $d, $this->utilisateur());
        } catch (SalleOccupee $e) {
            $this->addError('evenement.service_id', $e->getMessage());

            return;
        } catch (RegleMetier $e) {
            $this->addError('evenement.'.$e->champ, $e->getMessage());

            return;
        } catch (RuntimeException $e) {
            $this->addError('evenement.service_id', $e->getMessage());

            return;
        }

        $this->edition = null;
        unset($this->contrat);
        session()->flash('succes', 'Événement enregistré.');
    }

    // ── Annulation ─────────────────────────────────────────────────────

    public string $motif_choix = '';

    public string $motif_details = '';

    /** @var list<int> services cochés = annulés avec la salle */
    public array $services_annules = [];

    #[Locked]
    public ?int $serviceAAnnuler = null;

    public function peutAnnuler(): bool
    {
        $c = $this->contrat;
        $u = $this->utilisateur();

        return ! $c->estAnnulee() && ! $c->estPreContrat() && $u->peutVoir('annulation') && ! $u->estPartenaire();
    }

    public function peutReprogrammer(): bool
    {
        $c = $this->contrat;
        $u = $this->utilisateur();

        return $c->estAnnulee() && ! $c->estPreContrat() && $u->peutVoirUne(['annulation', 'salle']) && ! $u->estPartenaire();
    }

    public function ouvrirAnnulation(): void
    {
        abort_unless($this->peutAnnuler(), 403);
        $this->reset('motif_choix', 'motif_details', 'serviceAAnnuler');
        $this->services_annules = $this->contrat->services->reject->estAnnulee()->pluck('id')->all();
        $this->resetErrorBag();
        $this->edition = 'annulation';
    }

    public function annulerContrat(AnnulationService $annulations)
    {
        abort_unless($this->peutAnnuler(), 403);
        $motif = $this->motifValide('salle');
        if ($motif === null) {
            return null;
        }

        try {
            $annulations->annulerContrat($this->contrat, $this->utilisateur(), $motif, $this->services_annules);
        } catch (RegleMetier $e) {
            $this->addError($e->champ === 'general' ? 'motif_choix' : $e->champ, $e->getMessage());

            return null;
        }

        // La feuille à faire signer s'ouvre et s'imprime directement, comme avant.
        return $this->redirectRoute('annulations.feuille', ['reservation' => $this->contratId, 'imprimer' => 1]);
    }

    public function ouvrirAnnulationService(int $id): void
    {
        $u = $this->utilisateur();
        abort_unless($u->peutVoir('annulation') && ! $u->estPartenaire(), 403);
        $service = $this->contrat->services->firstWhere('id', $id);
        abort_unless($service && ! $service->estAnnulee(), 404);
        $this->reset('motif_choix', 'motif_details');
        $this->serviceAAnnuler = $id;
        $this->resetErrorBag();
        $this->edition = 'annulation_service';
    }

    #[Computed]
    public function serviceEnCours(): ?Reservation
    {
        return $this->serviceAAnnuler ? $this->contrat->services->firstWhere('id', $this->serviceAAnnuler) : null;
    }

    public function annulerService(AnnulationService $annulations)
    {
        $u = $this->utilisateur();
        abort_unless($u->peutVoir('annulation') && ! $u->estPartenaire(), 403);
        $service = $this->serviceEnCours;
        abort_unless($service !== null, 404);
        $motif = $this->motifValide($service->type_service);
        if ($motif === null) {
            return null;
        }

        try {
            $annulations->annulerService($service, $u, $motif);
        } catch (RegleMetier $e) {
            $this->addError('motif_choix', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('annulations.feuille', ['reservation' => $service->id, 'imprimer' => 1]);
    }

    /** Motif choisi dans la liste (+ détails), ou écrit si « Autre ». */
    private function motifValide(string $type): ?string
    {
        $this->validate([
            'motif_choix' => ['required', Rule::in([...AnnulationService::motifs($type), 'autre'])],
            'motif_details' => ['nullable', 'required_if:motif_choix,autre', 'string', 'max:400'],
        ], ['motif_details.required_if' => 'Écrivez le motif.'], ['motif_choix' => 'motif', 'motif_details' => 'détails']);

        $motif = AnnulationService::motif($this->motif_choix, $this->motif_details, $type);
        if ($motif === '') {
            $this->addError('motif_details', 'Écrivez le motif.');

            return null;
        }

        return $motif;
    }

    #[Computed]
    public function servicesGardes()
    {
        return $this->contrat->estAnnulee() ? app(AnnulationService::class)->servicesGardes($this->contrat) : collect();
    }

    public function fermer(): void
    {
        $this->edition = null;
        $this->resetErrorBag();
    }

    #[Computed]
    public function salles()
    {
        // une salle fermée reste proposée si c'est celle du contrat
        return Salle::where('active', true)->orWhere('id', $this->contrat->service_id)->orderBy('id')->get();
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    /** L'équipe ou l'évaluation a changé dans le bloc Jour J : l'en-tête suit. */
    #[On('jour-j-modifie')]
    #[On('distribution-modifiee')]
    #[On('service-modifie')]
    public function rafraichir(): void
    {
        unset($this->contrat);
    }

    // ── Service associé ouvert dans une fenêtre (sa fiche complète : encaisser, modifier, annuler, documents) ──

    public function ouvrirService(int $id): void
    {
        abort_unless($this->contrat->services->contains('id', $id), 404);
        $this->serviceOuvert = $id;
    }

    #[On('fermer-service')]
    public function fermerService(): void
    {
        $this->serviceOuvert = null;
        unset($this->contrat);
    }

    /**
     * Données de l'écran d'accueil (affiche des mariés pour l'écran vertical de la salle) : nom arabe de l'espace,
     * photo de la salle (fond du haut), type d'événement, deux prénoms au plus, jour, date, heure, contacts et site.
     *
     * @return array<string, mixed>
     */
    public function affiche(): array
    {
        $c = $this->contrat;
        $nomSalle = (string) ($c->salle?->nom ?? 'Queen Park');
        $salle = $nomSalle;
        foreach (['Farhet' => 'فرحة العمر', 'Ellila' => 'الليلة عرسي', 'Soltana' => 'سلطانة'] as $fr => $ar) {
            if (stripos($nomSalle, $fr) !== false) {
                $salle = $ar;
            }
        }
        $texte = html_entity_decode(trim((string) ($c->noms_maries ?: $c->nom_client ?: 'Événement')), ENT_QUOTES, 'UTF-8');
        $texte = trim((string) preg_replace('/^[^:]{0,20}:\s*/u', '', $texte)); // « Mariage : Sami & Rim » → « Sami & Rim »
        $noms = array_values(array_filter(array_map('trim', preg_split('/\s+(?:&|w|et|و|-)\s+/iu', $texte) ?: [])));
        $date = $c->date_reservation;
        $mois = ['JANVIER', 'FÉVRIER', 'MARS', 'AVRIL', 'MAI', 'JUIN', 'JUILLET', 'AOÛT', 'SEPTEMBRE', 'OCTOBRE', 'NOVEMBRE', 'DÉCEMBRE'];
        $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        $photo = $c->service_id ? VitrinePhoto::where('id_salle', $c->service_id)->orderBy('ordre')->orderBy('id')->first() : null;
        $societe = config('queenpark.societe');
        $reseaux = array_keys(array_filter(['instagram' => $societe['instagram'] ?? null, 'facebook' => $societe['facebook'] ?? null, 'tiktok' => $societe['tiktok'] ?? null]));
        $instagram = trim((string) parse_url((string) ($societe['instagram'] ?? ''), PHP_URL_PATH), '/');
        $site = route('vitrine.accueil', ['langue' => 'fr']);

        return [
            'prefixe' => 'فضاء',
            'salle' => $salle,
            'photo' => $photo?->url(),
            'type' => $c->typeEvenement() ?: 'Événement',
            'noms' => array_map(fn ($n) => mb_convert_case($n, MB_CASE_TITLE, 'UTF-8'), array_slice($noms, 0, 2)),
            'jourSemaine' => $date ? $jours[$date->dayOfWeek] : '',
            'jour' => $date?->format('d') ?? '',
            'mois' => $date ? mb_convert_case($mois[$date->month - 1], MB_CASE_TITLE, 'UTF-8') : '',
            'annee' => $date?->format('Y') ?? '',
            'heure' => $c->heure_debut ? Format::heure($c->heure_debut) : '',
            'q' => asset('images/q-couronne.png'),
            'telephones' => array_values((array) ($societe['telephones'] ?? [])),
            'reseau' => $instagram !== '' ? $instagram : null,
            'reseaux' => $reseaux,
            'site' => preg_replace('#^www\.#', '', (string) parse_url($site, PHP_URL_HOST)).(parse_url($site, PHP_URL_PORT) ? ':'.parse_url($site, PHP_URL_PORT) : ''),
            'lienSite' => $site,
            'fichier' => str_replace([' ', "'"], '_', $nomSalle).'_'.($date?->format('d_m_Y') ?? '').'.png',
        ];
    }

    /** L'équipe a vu la préparation du mariage remplie par le couple. */
    public function preparationVue(): void
    {
        PreparationMariage::where('id_reservation', $this->contratId)->whereNull('vu_equipe_a')->update(['vu_equipe_a' => now()]);
    }

    /** Facture sur demande du client : numéro de l'année, lignes et montants figés. */
    public function etablirFacture(FactureService $factures): void
    {
        abort_unless($this->peutModifier(), 403);
        try {
            $f = $factures->etablir($this->contrat, $this->utilisateur());
        } catch (RegleMetier $e) {
            session()->now('erreur', $e->getMessage());

            return;
        }
        session()->now('succes', 'Facture '.$f->reference().' établie.');
        $this->dispatch('ouvrir-document', titre: 'Facture', url: route('contrats.document', ['reservation' => $this->contratId, 'document' => 'facture']));
    }

    public function render(JourJService $jourJ, PlanningSoiree $planning)
    {
        $c = $this->contrat;
        $jourJActif = ! $c->estPreContrat();

        return view('livewire.salles.fiche-contrat', [
            'equipe' => $jourJActif ? $jourJ->equipe($c) : collect(),
            'evaluation' => $jourJActif ? $jourJ->evaluation($c) : null,
            'preparation' => PreparationMariage::firstWhere('id_reservation', $c->id),
            'remise' => RemiseContrat::firstWhere('id_reservation', $c->id),
            'facture' => $c->estPreContrat() ? null : FactureService::de($c),
            // planning général : salle + services liés (troupe, artiste, photographe, limousine)
            'planning' => $planning->pour($c),
        ])
            ->title(($c->estPreContrat() ? 'Pré-réservation' : 'Contrat').' n° '.($c->numero ?? $c->id));
    }
}
