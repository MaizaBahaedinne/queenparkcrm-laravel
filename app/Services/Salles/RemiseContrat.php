<?php

namespace App\Services\Salles;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\EspaceClient;
use App\Models\RemiseContrat as Remise;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Historique;
use App\Services\Tarifs\PhotoArtiste;
use App\Services\Vitrine\Heros;
use App\Services\Vitrine\SiteVitrine;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Support\DetailsService;
use App\Support\Format;
use App\Support\TrajetLimousine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Remise du contrat de salle au client, après l'impression : la checklist des points que l'employé
 * explique (le contrat en détail, la connexion à l'espace client, ses services, puis chaque service réservé)
 * et ce qu'affiche l'écran tourné vers le client (deuxième écran).
 *
 * Chaque point : cle, section, titre, icone, dire (ce que l'employé explique), ecran (titre, sous, puces),
 * qr (le QR d'accès direct s'affiche à l'écran), auto (coché tout seul quand le client est connecté).
 * Une vidéo s'affiche à l'écran client quand le fichier public/videos/remise/{cle}.mp4 existe.
 */
class RemiseContrat
{
    public const SECTIONS = [
        'contrat' => ['Le contrat en détail', 'bi-file-earmark-text'],
        'connexion' => ['Connexion à l\'espace client', 'bi-phone'],
        'espace' => ['Les services de l\'espace client', 'bi-grid-1x2'],
        'services' => ['Les services réservés', 'bi-stars'],
    ];

    /**
     * Points montrés sur le contrat lui-même à l'écran client : la partie marquée data-remise="{cle}"
     * dans salles/contrat-location.blade.php est agrandie et mise en évidence.
     */
    public const EXTRAITS = ['contrat-evenement', 'contrat-prix', 'contrat-options', 'contrat-conditions', 'contrat-annulation', 'contrat-signature', 'connexion-raccourci'];

    /** Durée pendant laquelle l'écran client garde le point affiché. */
    private const DUREE_ECRAN = 6 * 3600;

    public function remise(Reservation $r): Remise
    {
        return Remise::firstOrNew(['id_reservation' => $r->id]);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function points(Reservation $r): Collection
    {
        return collect([...$this->contrat($r), ...$this->connexion($r), ...$this->espace($r), ...$this->services($r)])
            ->map(fn (array $p) => ['demo' => self::demo($p['demo'] ?? [], $r)] + $p + ['qr' => false, 'auto' => false, 'video' => self::video($p['cle']),
                'extrait' => in_array($p['cle'], self::EXTRAITS, true) ? route('contrats.location', $r) : null, 'galerie' => null, 'vitrine' => null]);
    }

    /** Comptes de l'espace client du contrat (un par numéro), avec la date de dernière connexion. */
    public function comptes(Reservation $r): Collection
    {
        return $r->espace_client_ferme ? collect() : app(AccesEspaceClient::class)->comptes($r);
    }

    /** Le compte du client qui s'est connecté le plus récemment, s'il y en a un. */
    public function compteConnecte(Reservation $r): ?EspaceClient
    {
        return $this->comptes($r)->pluck('compte')->filter(fn (EspaceClient $c) => $c->derniere_connexion !== null)
            ->sortByDesc('derniere_connexion')->first();
    }

    /** Points cochés : ceux de l'employé, plus la connexion quand le client s'est connecté. */
    public function coches(Reservation $r, Remise $remise): array
    {
        $coches = array_keys($remise->points ?? []);
        if ($this->compteConnecte($r)) {
            $coches[] = 'connexion-compte';
        }

        return array_values(array_unique($coches));
    }

    public function basculer(Reservation $r, string $cle, Utilisateur $par): Remise
    {
        abort_unless($this->points($r)->contains('cle', $cle), 404);
        $remise = $this->remise($r);
        $points = $remise->points ?? [];
        if (isset($points[$cle])) {
            unset($points[$cle]);
        } else {
            $points[$cle] = ['le' => now()->format('Y-m-d H:i:s'), 'par' => $par->nom];
        }
        $remise->points = $points;
        $remise->save();

        return $remise;
    }

    public function terminer(Reservation $r, Utilisateur $par): Remise
    {
        $remise = $this->remise($r);
        $total = $this->points($r)->count();
        $faits = count($this->coches($r, $remise));
        $remise->fill(['terminee_le' => now(), 'terminee_par' => $par->nom])->save();
        $manquants = $this->points($r)->whereNotIn('cle', $this->coches($r, $remise))->pluck('titre')->all();
        app(Historique::class)->noter($r, $par, "Remise du contrat au client faite ({$faits}/{$total} points).", [], $manquants ? ['Points non cochés : '.implode(', ', $manquants)] : []);
        $this->afficher($r, null);

        return $remise;
    }

    /** Point affiché sur l'écran client (null : écran d'accueil). */
    public function afficher(Reservation $r, ?string $cle): void
    {
        Cache::put(self::cleEcran($r), $cle, self::DUREE_ECRAN);
    }

    public function affiche(Reservation $r): ?string
    {
        return Cache::get(self::cleEcran($r));
    }

    /**
     * Pages de l'espace client montrées dans le téléphone de l'écran client (mode démo, lecture seule) :
     * [libellé, nom de route, paramètres] → [libellé, adresse].
     *
     * @param  list<array{0: string, 1: string, 2?: array<string, int>}>  $pages
     * @return list<array{0: string, 1: string}>
     */
    private static function demo(array $pages, Reservation $r): array
    {
        if ($r->espace_client_ferme) {
            return [];
        }

        return array_map(fn ($p) => [$p[0], route($p[1], ($p[2] ?? []) + ['demo' => 1])], $pages);
    }

    public static function video(string $cle): ?string
    {
        foreach (['mp4', 'webm'] as $ext) {
            if (is_file(public_path("videos/remise/{$cle}.{$ext}"))) {
                return asset("videos/remise/{$cle}.{$ext}");
            }
        }

        return null;
    }

    private static function cleEcran(Reservation $r): string
    {
        return "remise:{$r->id}:ecran";
    }

    // ───────────────────────── Le contrat ─────────────────────────

    private function contrat(Reservation $r): array
    {
        $m = fn ($v) => Format::montant((float) $v, false).' DT';
        $salle = $r->salle?->nom ?? 'la salle';
        $date = ucfirst(Format::date($r->date_reservation, 'l j F Y'));
        $horaires = Format::heure($r->heure_debut).' à '.Format::heure($r->heure_fin);
        $limite = $r->date_reservation->copy()->subDays(30)->format('d/m/Y');
        $estCuisine = fn (string $o) => mb_stripos($o, 'cuisine') !== false || mb_strpos($o, 'مطبخ') !== false;
        $options = collect($r->optionsSalle())->map(fn ($o) => $estCuisine($o) ? 'Cuisine pour le dîner, disponible dès 9 h le jour J' : $o);
        $avecCuisine = collect($r->optionsSalle())->contains($estCuisine);

        return [
            ['cle' => 'contrat-evenement', 'section' => 'contrat', 'titre' => 'L\'événement : salle, date et horaires', 'icone' => 'bi-calendar-heart',
                'dire' => ["Salle {$salle}, le {$date}, de {$horaires}.", $r->nombre_invites ? "{$r->nombre_invites} invités prévus (dans la limite de la capacité de la salle)." : 'Le nombre d\'invités reste dans la limite de la capacité de la salle.',
                    'Le client arrive 1 h avant le début (état des lieux d\'entrée) et reste 20 min après la fin (état des lieux de sortie).'],
                'ecran' => ['titre' => 'Votre événement', 'sous' => "Salle {$salle}", 'puces' => [$date, "De {$horaires}", 'Arrivée 1 h avant · départ 20 min après la fin']]],
            ['cle' => 'contrat-prix', 'section' => 'contrat', 'titre' => 'Le prix, l\'avance et le reste à payer', 'icone' => 'bi-cash-coin',
                'dire' => ['Prix total '.$m($r->prix_total).', avance versée '.$m($r->avance).', reste '.$m($r->reste).'.',
                    "La totalité est payée au plus tard le {$limite} (30 jours avant), en espèces ou par carte bancaire.",
                    'Chaque paiement donne un reçu, visible aussi dans l\'espace client.'],
                'ecran' => ['titre' => 'Votre paiement', 'sous' => 'Prix total '.$m($r->prix_total), 'puces' => ['Avance versée : '.$m($r->avance), 'Reste à payer : '.$m($r->reste), "À régler au plus tard le {$limite}", 'Espèces ou carte bancaire']]],
            ['cle' => 'contrat-options', 'section' => 'contrat', 'titre' => 'Ce qui est inclus', 'icone' => 'bi-gift',
                'dire' => [...$options->map(fn ($o) => "Inclus : {$o}.")->all(), 'Service : '.($avecCuisine ? '7 serveurs + maître de salle.' : '6 serveurs + maître de salle + eau pour la soirée.')],
                'ecran' => ['titre' => 'Ce qui est inclus', 'sous' => 'Pour votre soirée', 'puces' => [...$options->all(), $avecCuisine ? '7 serveurs + maître de salle' : '6 serveurs + maître de salle + eau pour la soirée']]],
            ['cle' => 'contrat-conditions', 'section' => 'contrat', 'titre' => 'Les conditions de location', 'icone' => 'bi-list-ol',
                'dire' => ['Le matériel est rendu propre et en bon état ; le mobilier ne sort pas de la salle.', 'Le client fournit l\'autorisation du poste de police de Mornag.',
                    'Usage uniquement pour l\'événement déclaré ; contrat nominatif, ni cession ni sous-location.', 'Alcool et cigarettes strictement interdits à l\'intérieur ; Queen Park n\'est pas responsable du parking.'],
                'ecran' => ['titre' => 'Les règles de la salle', 'sous' => 'Pour une soirée sereine', 'puces' => ['Matériel rendu propre et en bon état', 'Autorisation du poste de police de Mornag', 'Contrat nominatif, pour l\'événement déclaré', 'Alcool et cigarettes interdits à l\'intérieur']]],
            ['cle' => 'contrat-annulation', 'section' => 'contrat', 'titre' => 'Annulation et report', 'icone' => 'bi-exclamation-octagon',
                'dire' => ['En cas d\'annulation, aucun remboursement : l\'avance et les sommes versées restent acquises.', 'Un report annule ce contrat et un nouveau est signé, en tenant compte de l\'avance ; à moins de 2 mois de la date, les arrhes restent dues.'],
                'ecran' => ['titre' => 'Annulation et report', 'sous' => 'Bon à savoir', 'puces' => ['Annulation : aucun remboursement', 'Report : nouveau contrat, avance prise en compte', 'À moins de 2 mois : les arrhes restent dues']]],
            ['cle' => 'contrat-signature', 'section' => 'contrat', 'titre' => 'Signature et exemplaire du client', 'icone' => 'bi-pen',
                'dire' => ['Le client signe avec « Lu et approuvé » ; il garde un exemplaire.', 'Montrer l\'adresse à mettre sur les invitations (au recto du contrat).'],
                'ecran' => ['titre' => 'Votre contrat', 'sous' => 'Signé en deux exemplaires', 'puces' => ['Un exemplaire pour vous', 'L\'adresse pour vos invitations est au recto', 'Retrouvez-le aussi dans votre espace client']]],
        ];
    }

    // ───────────────────────── Connexion ─────────────────────────

    private function connexion(Reservation $r): array
    {
        return [
            ['cle' => 'connexion-compte', 'section' => 'connexion', 'titre' => 'Le client est connecté à son espace', 'icone' => 'bi-qr-code-scan', 'qr' => true, 'auto' => true,
                'dire' => ['Le client scanne le QR code (au verso du contrat ou sur l\'écran) avec l\'appareil photo de son téléphone.', 'Ou il ouvre l\'espace client et tape son numéro et son code à 6 chiffres.', 'Ce point se coche tout seul dès que le client est connecté.'],
                'ecran' => ['titre' => 'Votre espace client', 'sous' => 'Scannez avec l\'appareil photo de votre téléphone', 'puces' => []]],
            ['cle' => 'connexion-raccourci', 'section' => 'connexion', 'titre' => 'Raccourci sur l\'écran d\'accueil du téléphone', 'icone' => 'bi-phone-vibrate',
                'dire' => ['Ajouter l\'espace client à l\'écran d\'accueil (menu du navigateur → « Ajouter à l\'écran d\'accueil »).', 'Rappeler que le code reste le même : il est au verso du contrat.'],
                'ecran' => ['titre' => 'Gardez-le sous la main', 'sous' => 'Ajoutez l\'espace client à votre écran d\'accueil', 'puces' => ['Menu du navigateur', '« Ajouter à l\'écran d\'accueil »', 'Votre code est au verso du contrat']]],
        ];
    }

    // ───────────────────────── Les services de l'espace client ─────────────────────────

    private function espace(Reservation $r): array
    {
        $demo = [
            'espace-contrats' => [['Accueil', 'client.accueil'], ['Contrat', 'client.contrat', ['contrat' => $r->id]], ['Documents', 'client.documents']],
            'espace-messagerie' => [['Messagerie', 'client.messagerie']],
            'espace-preparation' => [['Préparation', 'client.preparation']],
            'espace-invitations' => [['Invitations', 'client.invitations']],
            'espace-soiree' => [['Le jour J', 'client.soiree'], ['Avis', 'client.avis'], ['Après-vente', 'client.sav']],
        ];
        $p = fn ($cle, $titre, $icone, $dire, $ecranTitre, $sous, $puces) => ['cle' => $cle, 'section' => 'espace', 'titre' => $titre, 'icone' => $icone, 'dire' => $dire,
            'ecran' => ['titre' => $ecranTitre, 'sous' => $sous, 'puces' => $puces], 'demo' => $demo[$cle]];

        return [
            $p('espace-contrats', 'Contrats, paiements et documents', 'bi-file-earmark-text',
                ['Le client voit ses contrats, ce qu\'il a payé et le reste.', 'Il télécharge son contrat et ses reçus dans « Documents ».'],
                'Vos contrats et documents', 'Tout est au même endroit', ['Vos contrats et vos paiements', 'Le reste à payer, toujours à jour', 'Contrat et reçus à télécharger']),
            $p('espace-messagerie', 'La messagerie', 'bi-chat-heart',
                ['Pour toute question ou demande, le client nous écrit dans la messagerie ; l\'équipe répond ici.'],
                'La messagerie', 'Écrivez-nous à tout moment', ['Une question, une demande', 'L\'équipe vous répond ici', 'L\'historique est conservé']),
            $p('espace-preparation', 'La préparation de la fête', 'bi-clipboard-heart',
                ['Checklist de la fête : confirmation des invités, arrivée des mariés, entrée, gâteau.', 'Choix des musiques (entrée, gâteau), tables, régimes alimentaires, contact du jour J.', 'À remplir avant la fête : c\'est ce que l\'équipe suit le jour J.'],
                'Préparez votre fête', 'Votre checklist et vos choix', ['Arrivée des mariés, entrée, gâteau', 'Vos musiques', 'Tables et régimes alimentaires', 'Votre contact du jour J']),
            $p('espace-invitations', 'Les invitations en ligne', 'bi-envelope-heart',
                ['Carte d\'invitation en ligne aux couleurs de Queen Park, avec un lien personnalisé par invité.', 'Partage par WhatsApp, Messenger, Facebook, Instagram, TikTok…'],
                'Vos invitations en ligne', 'Une belle carte à partager', ['Un lien personnalisé par invité', 'Partage WhatsApp, Facebook, Instagram…', 'Le plan d\'accès à la salle']),
            $p('espace-soiree', 'Le jour J, l\'avis et l\'après-vente', 'bi-stars',
                ['Le jour J : l\'équipe à son service, les entrées reçues, l\'évaluation et la décharge.', 'Après la fête : donner son avis, et le service après-vente (objet oublié, caution, photos, facture…).'],
                'Le jour J et après', 'On reste à vos côtés', ['L\'équipe à votre service', 'Les entrées reçues', 'Votre avis', 'Le service après-vente']),
        ];
    }

    // ───────────────────────── Les services réservés ─────────────────────────

    private function services(Reservation $r): array
    {
        $reserves = $r->services()->get()->reject(fn (Reservation $s) => $s->estAnnulee());
        $points = [];

        foreach ($reserves as $s) {
            $quand = $s->date_reservation->format('d/m/Y').($s->heure_debut ? ' à '.Format::heure($s->heure_debut) : '');
            $prix = 'Prix '.Format::montant((float) $s->prix_total, false).' DT, reste '.Format::montant((float) $s->reste, false).' DT.';
            $base = ['cle' => "service-{$s->id}", 'section' => 'services'];

            if ($s->type_service === 'limousine') {
                $trajet = TrajetLimousine::depuis($s);
                $etapes = collect($trajet->etapes)->pluck('nom')->filter()->implode(' → ');
                $points[] = $base + ['titre' => 'Limousine · '.$trajet->voiture, 'icone' => 'bi-car-front-fill', 'demo' => [['Ma limousine', 'client.limousine', ['limousine' => $s->id]]],
                    'dire' => ["Départ le {$quand}. Trajet : ".($etapes ?: 'à préciser').' → '.($trajet->arrivee ?: 'Queen Park').'.', $prix,
                        'Dans l\'espace client : le couple indique sa localisation comme point du trajet, et suit la limousine le jour J.'],
                    'ecran' => ['titre' => 'Votre limousine', 'sous' => $trajet->voiture, 'puces' => ["Départ le {$quand}", 'Indiquez votre position dans l\'espace client', 'Suivez la limousine en direct le jour J']]];
            } else {
                $d = DetailsService::depuis($s);
                $conf = config("queenpark.services_lies.{$s->type_service}");
                [$detail, $puces] = match ($s->type_service) {
                    'troupe' => [($d->musiciens ? "{$d->musiciens} musiciens" : 'Troupe').($d->chanteurs ? ' avec '.implode(', ', array_map(SiteVitrine::nomPropre(...), $d->chanteurs)) : ''), ['Vos musiques : dans « Préparation »', 'Contrat et reçus dans « Documents »']],
                    'prestation' => ['Artiste : '.($d->artiste ? SiteVitrine::nomPropre($d->artiste) : 'à préciser'), ['L\'artiste est là à l\'heure prévue', 'Contrat et reçus dans « Documents »']],
                    default => ['Pack : '.($d->pack ?: 'à préciser'), ['Le photographe est présent le jour J', 'Contrat et reçus dans « Documents »']],
                };
                // photos : la troupe et les chanteurs de la soirée, l'artiste, ou le travail du photographe
                $chanteurs = array_map(fn ($n) => [SiteVitrine::nomPropre($n), PhotoArtiste::parNom('chanteur', $n)], $d->chanteurs);
                $pastilles = [['bi-calendar-event', ucfirst(Format::date($s->date_reservation, 'l j F')).($s->heure_debut ? ' · '.Format::heure($s->heure_debut) : '')]];
                $galerie = match ($s->type_service) {
                    'troupe' => ['surtitre' => 'Votre troupe musicale', 'titre' => config('queenpark.services_lies.troupe.nom_troupe'),
                        'sous' => ($d->musiciens ? "{$d->musiciens} musiciens" : 'La troupe').($chanteurs ? ' · '.count($chanteurs).' voix pour votre soirée' : ' · instrumental'),
                        'image' => $this->photoTroupe(), 'personnes' => $chanteurs, 'titrePersonnes' => count($chanteurs) > 1 ? 'Ils chanteront pour vous' : 'En chant pour vous',
                        'pastilles' => [...$pastilles, ['bi-music-note-list', 'Vos musiques dans « Préparation »'], ['bi-file-earmark-text', 'Contrat et reçus dans « Documents »']]],
                    'prestation' => ['surtitre' => 'Votre artiste', 'titre' => $d->artiste ? SiteVitrine::nomPropre($d->artiste) : 'Artiste à préciser', 'sous' => 'Sur scène pour votre soirée',
                        'image' => null, 'personnes' => $d->artiste ? [[SiteVitrine::nomPropre($d->artiste), PhotoArtiste::parNom('artiste', $d->artiste)]] : [], 'titrePersonnes' => null,
                        'pastilles' => [...$pastilles, ['bi-clock', 'Présent à l\'heure prévue'], ['bi-file-earmark-text', 'Contrat et reçus dans « Documents »']]],
                    default => ['surtitre' => 'Votre photographe', 'titre' => $d->pack ?: 'Photographe', 'sous' => 'Les plus beaux moments de votre soirée',
                        'image' => $this->photoService('photographe'), 'personnes' => [], 'titrePersonnes' => null,
                        'pastilles' => [...$pastilles, ['bi-camera', 'Présent tout au long de la soirée'], ['bi-images', 'Vos photos remises après la fête']]],
                };
                $points[] = $base + ['galerie' => $galerie, 'titre' => ($conf['titre'] ?? ucfirst($s->type_service)).' · '.$detail, 'icone' => $conf['icone'] ?? 'bi-star',
                    'dire' => ["{$detail}, le {$quand}.", $prix, 'Son contrat et ses reçus sont dans l\'espace client.'],
                    'ecran' => ['titre' => $conf['titre'] ?? ucfirst($s->type_service), 'sous' => $detail, 'puces' => ["Le {$quand}", ...$puces]]];
            }
        }

        $types = ['limousine' => 'Limousine', 'troupe' => 'Troupe musicale', 'prestation' => 'Artiste', 'photographe' => 'Photographe'];
        $libres = collect($types)->except($reserves->pluck('type_service')->all());
        if ($libres->isNotEmpty()) {
            $points[] = ['cle' => 'services-proposer', 'section' => 'services', 'titre' => 'Proposer les services non réservés', 'icone' => 'bi-plus-circle',
                'dire' => ['Présenter : '.$libres->implode(', ').'.', 'Ils s\'ajoutent au contrat et apparaissent dans l\'espace client.'],
                'ecran' => ['titre' => 'Complétez votre soirée', 'sous' => 'Nos services', 'puces' => $libres->values()->all()],
                'vitrine' => $libres->map(fn ($nom, $type) => $this->carteService($type, $nom))->values()->all()];
        }

        return $points;
    }

    // ───────────────────────── Photos (site vitrine, tarifs & artistes) ─────────────────────────

    /** Photo de la troupe : celle de la page « Services » du site, sinon la photo d'un chanteur. */
    private function photoTroupe(): ?string
    {
        return app(Heros::class)->pour('services', 'fr')['image']
            ?? Chanteur::whereNotNull('photo')->where('photo', '<>', '')->orderBy('ordre')->get()->map(fn ($c) => PhotoArtiste::url($c->photo))->filter()->first();
    }

    /** Première photo d'une page du site vitrine (photographe, limousine), sinon l'image de sa page. */
    private function photoService(string $page): ?string
    {
        $site = app(SiteVitrine::class);

        return $site->medias($page)->firstWhere('type', 'photo')?->urlPhoto()
            ?? app(Heros::class)->pour($page, 'fr')['image']
            ?? ($page === 'photographe' ? $site->photosSite(1)->first()?->url() : null);
    }

    /**
     * Carte d'un service non réservé : nom, image, phrase, et pour les artistes leurs portraits (diaporama animé).
     *
     * @return array{type: string, nom: string, image: ?string, sous: string, personnes: list<array{0: string, 1: ?string}>}
     */
    private function carteService(string $type, string $nom): array
    {
        return match ($type) {
            'limousine' => ['type' => $type, 'nom' => $nom, 'image' => $this->photoService('limousine'), 'sous' => 'Votre arrivée en limousine avec chauffeur', 'personnes' => []],
            'troupe' => ['type' => $type, 'nom' => $nom, 'image' => $this->photoTroupe(), 'sous' => config('queenpark.services_lies.troupe.nom_troupe'),
                'personnes' => Chanteur::whereNotNull('photo')->where('photo', '<>', '')->orderBy('ordre')->orderBy('id')->get()
                    ->map(fn ($c) => [SiteVitrine::nomPropre($c->nom), PhotoArtiste::url($c->photo)])->filter(fn ($c) => $c[1])->unique(0)->take(6)->values()->all()],
            'prestation' => ['type' => $type, 'nom' => $nom, 'image' => null, 'sous' => 'Chanteurs, animation, spectacles',
                'personnes' => app(SiteVitrine::class)->artistes()->map(fn ($f) => [$f->nom(), $f->portrait])->take(12)->values()->all()
                    ?: Artiste::whereNotNull('photo')->where('photo', '<>', '')->orderBy('ordre')->get()->map(fn ($a) => [SiteVitrine::nomPropre($a->nom), PhotoArtiste::url($a->photo)])->filter(fn ($a) => $a[1])->take(12)->values()->all()],
            default => ['type' => $type, 'nom' => $nom, 'image' => $this->photoService('photographe'), 'sous' => 'Photos et vidéos de votre soirée', 'personnes' => []],
        };
    }
}
