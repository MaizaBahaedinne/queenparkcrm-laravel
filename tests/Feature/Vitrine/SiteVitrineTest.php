<?php

namespace Tests\Feature\Vitrine;

use App\Livewire\SiteVitrine\Page as Admin;
use App\Livewire\Vitrine\Devis;
use App\Livewire\Vitrine\Disponibilite;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Satisfaction;
use App\Models\Utilisateur;
use App\Models\VitrinePhoto;
use App\Models\VitrineSalle;
use App\Models\VitrineTexte;
use App\Services\Personnel\CentreNotifications;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteVitrineTest extends TestCase
{
    use RefreshDatabase;

    private Salle $ellila;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('vitrine');
        RateLimiter::clear('vitrine-devis:127.0.0.1');
        $this->ellila = Salle::factory()->create(['nom' => 'Ellila Ersi', 'active' => true]);
    }

    private function avis(array $attrs = [], array $reservation = []): Satisfaction
    {
        $r = Reservation::factory()->create($reservation + ['service_id' => $this->ellila->id, 'noms_maries' => 'Sami Ben Ali & Rim Trabelsi']);

        return Satisfaction::create($attrs + [
            'id_reservation' => $r->id, 'note_salle' => 5, 'note_service' => 4, 'remarque' => 'Soirée magnifique',
            'photo_client' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('p.png', 20, 20)->getContent()),
            'afficher_diaporama' => true, 'ajoute_par' => 'Ali', 'date_ajout' => now(),
        ]);
    }

    public function test_avis_sans_remarque_utile_ni_phrase_inventee(): void
    {
        $this->assertNull(SiteVitrine::remarqueParlante('Ras'));
        $this->assertNull(SiteVitrine::remarqueParlante(' r.a.s '));
        $this->assertNull(SiteVitrine::remarqueParlante('Merci !'));
        $this->assertSame('Soirée magnifique, merci', SiteVitrine::remarqueParlante('Soirée magnifique, merci'));

        $this->avis(['remarque' => 'Ras']);
        $this->get(route('vitrine.avis', ['langue' => 'fr']))->assertOk()->assertSee('Sami &amp; Rim', false)
            ->assertDontSee('Ras</p>', false)->assertDontSee(__('vitrine.avis.defaut', [], 'fr'));
    }

    public function test_pages_publiques_dans_les_trois_langues(): void
    {
        foreach (['fr' => 'Nos salles', 'ar' => 'قاعاتنا', 'en' => 'Our venues'] as $langue => $menu) {
            foreach (['accueil', 'salles', 'services', 'avis', 'disponibilite', 'devis'] as $page) {
                $this->get(route('vitrine.'.$page, ['langue' => $langue]))->assertOk()->assertSee($menu)->assertDontSee(route('vitrine.galerie', ['langue' => $langue]));
            }
            // galerie vide : pas dans le menu, et la page renvoie à l'accueil
            $this->get(route('vitrine.galerie', ['langue' => $langue]))->assertRedirect(route('vitrine.accueil', ['langue' => $langue]));
        }
        VitrinePhoto::create(['fichier' => 'g.jpg', 'ordre' => 1]);
        $this->get(route('vitrine.galerie', ['langue' => 'fr']))->assertOk()->assertSee('Galerie');
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee(route('vitrine.galerie', ['langue' => 'fr']));
        $this->get(route('vitrine.accueil', ['langue' => 'ar']))->assertSee('dir="rtl"', false);
        $this->get(route('vitrine.salle', ['langue' => 'en', 'slug' => VitrineSalle::firstOrFail()->slug]))->assertOk()->assertSee('Ellila Ersi');
        $this->get('/de')->assertNotFound();
        // Le site est la page par défaut, dans la langue du navigateur.
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/')->assertRedirect(route('vitrine.accueil', ['langue' => 'fr']));
        $this->withHeader('Accept-Language', 'ar-TN,ar;q=0.9')->get('/')->assertRedirect(route('vitrine.accueil', ['langue' => 'ar']));
        $this->get(route('vitrine.salle', ['langue' => 'fr', 'slug' => 'inconnue']))->assertNotFound();
        $this->get(route('vitrine.sitemap'))->assertOk()->assertSee(url('/ar/salles'), false);
    }

    public function test_referencement_robots_sitemap_llms_et_donnees_structurees(): void
    {
        // robots.txt : back-office fermé, site public ouvert, sitemap annoncé
        $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();
        foreach (['/accueil', '/contrats', '/connexion', '/espace-client', '/crm', '/salles', '/site-vitrine'] as $prive) {
            $this->assertStringContainsString("Disallow: {$prive}\n", $robots);
        }
        foreach (['/fr', '/ar', '/en', '/avis', '/livewire'] as $public) {
            $this->assertStringNotContainsString("Disallow: {$public}", $robots);
        }
        $this->assertStringContainsString('Sitemap: '.route('vitrine.sitemap'), $robots);

        // sitemap : les trois langues d'une page sont reliées
        $this->get(route('vitrine.sitemap'))->assertSee('hreflang="ar" href="'.url('/ar/salles').'"', false)->assertSee('hreflang="x-default"', false);

        // llms.txt : fiche lisible par les moteurs IA, sans HTML échappé
        $this->get('/llms.txt')->assertOk()->assertSee('# Queen Park')->assertSee('Ellila Ersi')
            ->assertSee(config('queenpark.societe.telephones.0'))->assertDontSee('&#039;', false);

        // Accueil : vrai titre, robots, Open Graph / Twitter, établissement local avec adresse et position
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))
            ->assertSee('<title>Queen Park · Salle des fêtes et mariage à Mornag, Ben Arous</title>', false)
            ->assertSee('name="robots" content="index, follow', false)->assertSee('twitter:card', false)
            ->assertSee('<script type="application/ld+json">{"@context":"https://schema.org","@graph":', false)
            ->assertSee('"@type":["EventVenue","LocalBusiness"]', false)->assertSee('"addressLocality":"Mornag"', false)
            ->assertSee('"@type":"GeoCoordinates"', false)->assertDontSee('BreadcrumbList', false);

        // Fiche d'une salle : fil d'Ariane Accueil › Nos salles › salle, et la salle comme lieu
        $this->get(route('vitrine.salle', ['langue' => 'fr', 'slug' => VitrineSalle::firstOrFail()->slug]))
            ->assertSee('BreadcrumbList', false)->assertSee('"name":"Nos salles"', false)->assertSee('"name":"Queen Park · Ellila Ersi"', false);

        // Préprod : tout est fermé aux moteurs
        config(['queenpark.vitrine.noindex' => true]);
        $this->assertSame("# Site de test : fermé aux moteurs de recherche.\nUser-agent: *\nDisallow: /\n", $this->get('/robots.txt')->getContent());
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee('name="robots" content="noindex, nofollow"', false);
    }

    public function test_aucun_prix_ni_client_sur_le_site(): void
    {
        $date = today()->addMonth()->toDateString();
        Reservation::factory()->create(['service_id' => $this->ellila->id, 'date_reservation' => $date, 'nom_client' => 'Zitouni', 'telephone' => '22333444', 'prix_total' => 9876]);

        Livewire::test(Disponibilite::class, ['date' => $date])
            ->assertSee('Ellila Ersi')->assertSee('Déjà réservée')
            ->assertDontSee('Zitouni')->assertDontSee('22333444')->assertDontSee('9876');
        $this->get(route('vitrine.salles', ['langue' => 'fr']))->assertDontSee('9876')->assertDontSee('Zitouni');
    }

    public function test_disponibilite_par_formule_sans_prix(): void
    {
        $date = today()->addMonth()->toDateString();
        $saison = \DB::table('tarif_saisons')->insertGetId(['nom' => 'Haute saison', 'couleur' => 'rouge']);
        \DB::table('tarif_periodes')->insert(['id_saison' => $saison, 'date_debut' => $date, 'date_fin' => $date]);
        $ligne = \DB::table('tarif_lignes')->insertGetId(['id_saison' => $saison, 'id_formule' => \DB::table('tarif_formules')->where('nom', 'Soirée')->value('id'), 'prix' => 7345]);
        \DB::table('tarif_ligne_salle')->insert(['id_ligne' => $ligne, 'id_salle' => $this->ellila->id]);
        Reservation::factory()->create(['service_id' => $this->ellila->id, 'date_reservation' => $date, 'heure_debut' => '20:00:00', 'heure_fin' => '23:59:00']);

        $creneaux = collect(app(SiteVitrine::class)->disponibilites($date))->firstWhere('salle.id_salle', $this->ellila->id)['creneaux'];
        $this->assertSame([false, true], [$creneaux['f'.\DB::table('tarif_formules')->where('nom', 'Soirée')->value('id')], $creneaux['f'.\DB::table('tarif_formules')->where('nom', 'Réception')->value('id')]]);
        Livewire::test(Disponibilite::class, ['date' => $date])
            ->assertSeeInOrder(['Réception', '16h – 19h', 'Soirée', '21h – minuit'])->assertSee('Partiellement libre')->assertDontSee('7345')->assertDontSee('7 345');
    }

    public function test_avis_montres_seulement_si_choisis_et_prenoms_seulement(): void
    {
        $montre = $this->avis();
        $cache = $this->avis(['afficher_diaporama' => false, 'remarque' => 'Avis privé']);

        $this->get(route('vitrine.avis', ['langue' => 'fr']))->assertOk()
            ->assertSee('Sami &amp; Rim', false)->assertSee('Soirée magnifique')
            ->assertDontSee('Ben Ali')->assertDontSee('Trabelsi')->assertDontSee('Avis privé');
        $this->get(route('vitrine.avis.photo', $montre->id))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('vitrine.avis.photo', $cache->id))->assertNotFound();
    }

    public function test_demande_de_devis_devient_un_prospect_et_une_notification(): void
    {
        $date = today()->addMonths(2)->toDateString();
        Livewire::withQueryParams(['date' => $date, 'salle' => $this->ellila->id])->test(Devis::class)
            ->assertSet('date', $date)
            ->set('nom', 'Yassine')->set('telephone', '+216 22 111 222')->set('evenement', 'fiancailles')
            ->set('services', ['troupe', 'photographe'])->set('message', 'Pour 300 personnes')
            ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true);

        $p = Prospect::sole();
        $this->assertSame([SiteVitrine::SOURCE, 'nouveau', 'Yassine', $this->ellila->id, $date], [$p->source, $p->statut, $p->nom, $p->id_salle, $p->date_souhaitee->toDateString()]);
        $this->assertStringContainsString('Pour 300 personnes', $p->notes);

        $groupes = collect(app(CentreNotifications::class)->pour(Utilisateur::factory()->avecPermissions('crm')->create()));
        $this->assertSame(1, $groupes->firstWhere('cle', 'site')['total']);
        $this->assertSame(0, $groupes->firstWhere('cle', 'relances')['total']); // pas en double
    }

    public function test_devis_controles_robot_et_limite(): void
    {
        Livewire::test(Devis::class)->set('telephone', '12')->set('date', today()->subDay()->toDateString())->call('envoyer')
            ->assertHasErrors(['nom', 'telephone', 'date']);

        // Robot (champ caché rempli) : réponse normale, rien d'enregistré.
        Livewire::test(Devis::class)->set('nom', 'Bot')->set('telephone', '22111222')->set('site_web', 'http://spam')
            ->call('envoyer')->assertSet('envoye', true);
        $this->assertSame(0, Prospect::count());

        config(['queenpark.vitrine.demandes_par_heure' => 2]);
        foreach ([1, 2] as $i) {
            Livewire::test(Devis::class)->set('nom', 'Client '.$i)->set('telephone', '2211122'.$i)->call('envoyer')->assertSet('envoye', true);
        }
        Livewire::test(Devis::class)->set('nom', 'Client 3')->set('telephone', '22111223')->call('envoyer')->assertHasErrors('telephone')->assertSet('envoye', false);
        $this->assertSame(2, Prospect::count());
    }

    public function test_administration_reservee_a_la_permission(): void
    {
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create())->get(route('site-vitrine'))->assertForbidden();
        $this->actingAs(Utilisateur::factory()->avecPermissions('vitrine')->create())->get(route('site-vitrine'))->assertOk()->assertSee('Ellila Ersi');
    }

    public function test_administration_fiche_photos_et_textes(): void
    {
        $admin = Utilisateur::factory()->avecPermissions('vitrine')->create();
        $t = Livewire::actingAs($admin)->test(Admin::class)->assertSet('ouverte', $this->ellila->id)
            ->set('fiche.slug', 'Mauvaise Adresse')->call('enregistrerFiche')->assertHasErrors('fiche.slug')
            ->set('fiche.slug', 'ellila')->set('fiche.capacite', '450')->set('fiche.accroche_ar', 'قاعة راقية')->set('fiche.description_fr', 'Grande salle lumineuse')
            ->call('enregistrerFiche')->assertHasNoErrors();
        $f = VitrineSalle::where('id_salle', $this->ellila->id)->sole();
        $this->assertSame(['ellila', 450, 'قاعة راقية'], [$f->slug, $f->capacite, $f->accroche_ar]);
        $this->get(route('vitrine.salle', ['langue' => 'ar', 'slug' => 'ellila']))->assertSee('قاعة راقية')->assertSee('450');
        $this->get(route('vitrine.salle', ['langue' => 'en', 'slug' => 'ellila']))->assertSee('Grande salle lumineuse'); // repli en français

        // Photos de la salle : réduites, rangées, supprimées.
        $t->set('photos', [UploadedFile::fake()->image('a.jpg', 3000, 2000), UploadedFile::fake()->image('b.png', 400, 300)])->assertHasNoErrors();
        [$a, $b] = VitrinePhoto::where('id_salle', $this->ellila->id)->orderBy('ordre')->get()->all();
        Storage::disk('vitrine')->assertExists($a->fichier);
        $this->assertSame(1920, getimagesize(Storage::disk('vitrine')->path($a->fichier))[0]);
        $t->call('deplacerPhoto', $b->id, -1);
        $this->assertSame([1, 2], [$b->fresh()->ordre, $a->fresh()->ordre]);
        $t->call('supprimerPhoto', $a->id);
        Storage::disk('vitrine')->assertMissing($a->fichier);
        $t->set('photos', [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertHasErrors('photos.*');

        // Masquer la salle : elle disparaît du site.
        $t->call('basculerVisible', $this->ellila->id);
        $this->get(route('vitrine.salle', ['langue' => 'fr', 'slug' => 'ellila']))->assertNotFound();

        // Galerie avec légendes.
        $t->call('choisirOnglet', 'galerie')->set('photos', [UploadedFile::fake()->image('g.jpg', 800, 600)]);
        $g = VitrinePhoto::whereNull('id_salle')->sole();
        $t->set("legendes.{$g->id}.en", 'The ballroom')->call('enregistrerLegendes');
        $this->assertSame('The ballroom', $g->fresh()->legende_en);

        // Textes : le champ vide garde le texte par défaut.
        $t->call('choisirOnglet', 'textes')->set('textes.apropos_titre.fr', 'Chez la reine')->call('enregistrerTextes')->assertHasNoErrors();
        $this->assertSame('Chez la reine', VitrineTexte::find('apropos_titre')->fr);
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee('Chez la reine');
        $this->get(route('vitrine.accueil', ['langue' => 'en']))->assertSee(trans('vitrine.defauts.apropos_titre', [], 'en'));
    }
}
