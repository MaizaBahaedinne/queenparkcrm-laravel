<?php

namespace Tests\Feature\Vitrine;

use App\Livewire\SiteVitrine\Artistes as AdminArtistes;
use App\Livewire\SiteVitrine\Medias as AdminMedias;
use App\Livewire\SiteVitrine\Page as Admin;
use App\Livewire\Vitrine\DemandeDevis;
use App\Livewire\Vitrine\Programmer;
use App\Models\Artiste;
use App\Models\PackPhoto;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrineArtiste;
use App\Models\VitrineMedia;
use App\Models\VitrineSalle;
use App\Services\Vitrine\SiteVitrine;
use App\Support\VideoSociale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** 🌐 Nouvelles pages du site : artistes, photographe, limousine, à propos, devis dans la page, simulateur « Programmer mon mariage ». */
class PagesVitrineTest extends TestCase
{
    use RefreshDatabase;

    private Salle $ellila;

    private Artiste $hamza;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('vitrine');
        RateLimiter::clear('vitrine-devis:127.0.0.1');
        $this->ellila = Salle::factory()->create(['nom' => 'Ellila Ersi', 'active' => true]);
        $this->hamza = Artiste::create(['nom_artiste' => 'Hamza DJ', 'prix' => 876.5, 'ordre' => 1]);
        PackPhoto::create(['nom_pack' => 'Pack Gold', 'prix' => 1987.25]);
    }

    public function test_liens_des_videos_des_reseaux(): void
    {
        $cas = [
            'https://www.instagram.com/reel/C9xYz12AbCd/?igsh=abc' => ['instagram', 'https://www.instagram.com/reel/C9xYz12AbCd/embed/', true],
            'instagram.com/p/C1aBcDeFgHi/' => ['instagram', 'https://www.instagram.com/p/C1aBcDeFgHi/embed/', false],
            'https://www.tiktok.com/@queenparktunisie/video/7312345678901234567?lang=fr' => ['tiktok', 'https://www.tiktok.com/player/v1/7312345678901234567?music_info=1&description=1&rel=0', true],
            'https://www.facebook.com/QueenParkTunisie/videos/1234567890123/' => ['facebook', 'https://www.facebook.com/plugins/video.php?href='.rawurlencode('https://www.facebook.com/watch/?v=1234567890123').'&show_text=false', false],
            'https://www.facebook.com/reel/987654321012' => ['facebook', null, true],
            'https://youtu.be/dQw4w9WgXcQ' => ['youtube', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&modestbranding=1&autoplay=1', false],
            'https://www.youtube.com/shorts/dQw4w9WgXcQ' => ['youtube', null, true],
        ];
        foreach ($cas as $url => [$reseau, $embed, $vertical]) {
            $v = VideoSociale::analyser($url);
            $this->assertNotNull($v, $url);
            $this->assertSame([$reseau, $vertical], [$v['reseau'], $v['vertical']], $url);
            if ($embed) {
                $this->assertSame($embed, $v['embed'], $url);
            }
        }
        foreach (['https://vm.tiktok.com/ZMabc123/', 'https://www.instagram.com/queenparktunisie/', 'https://exemple.com/video/123456789', 'javascript:alert(1)'] as $url) {
            $this->assertNull(VideoSociale::analyser($url), $url);
        }
    }

    /** Un artiste n'est montré sur le site qu'avec au moins une photo. */
    private function photoHamza(): void
    {
        VitrineMedia::create(['cible' => 'artiste-'.$this->hamza->id, 'type' => 'photo', 'fichier' => 'hamza.jpg', 'ordre' => 0]);
    }

    public function test_artistes_sans_photo_et_doublons_caches_noms_propres(): void
    {
        $this->photoHamza();
        $double = Artiste::create(['nom_artiste' => 'hamza dj (5)', 'prix' => 0, 'ordre' => 2]);
        VitrineMedia::create(['cible' => 'artiste-'.$double->id, 'type' => 'photo', 'fichier' => 'h2.jpg', 'ordre' => 0]);
        $sansPhoto = Artiste::create(['nom_artiste' => 'saif echem (8)', 'prix' => 0, 'ordre' => 3]);
        $minuscules = Artiste::create(['nom_artiste' => 'amira said', 'prix' => 0, 'ordre' => 4]);
        VitrineMedia::create(['cible' => 'artiste-'.$minuscules->id, 'type' => 'photo', 'fichier' => 'a.jpg', 'ordre' => 0]);

        $this->assertSame(['Hamza DJ', 'Amira Said'], app(SiteVitrine::class)->artistes()->map->nom()->all());
        $this->get(route('vitrine.artistes', ['langue' => 'fr']))->assertOk()->assertSee('Amira Said')->assertDontSee('saif echem')->assertDontSee('hamza dj (5)');
        $this->assertSame('Saif Echem', SiteVitrine::nomPropre($sansPhoto->nom_artiste));
        $this->assertSame('DJ Hamza', SiteVitrine::nomPropre('DJ Hamza'));
    }

    public function test_pages_des_artistes_sans_prix(): void
    {
        $this->photoHamza();
        $fiche = app(SiteVitrine::class)->fichesArtistes()->sole();
        $this->assertSame('hamza-dj', $fiche->slug);
        $fiche->update(['style_fr' => 'DJ · oriental & chaâbi', 'description_fr' => 'Une ambiance de folie.']);
        VitrineMedia::create(['cible' => 'artiste-'.$this->hamza->id, 'type' => 'video', 'url' => 'https://www.instagram.com/reel/C9xYz12AbCd/', 'reseau' => 'instagram', 'ordre' => 1]);

        $this->get(route('vitrine.artistes', ['langue' => 'fr']))->assertOk()->assertSee('Hamza DJ')->assertSee(route('vitrine.artiste', ['langue' => 'fr', 'slug' => 'hamza-dj']), false);
        $this->get(route('vitrine.artiste', ['langue' => 'fr', 'slug' => 'hamza-dj']))->assertOk()
            ->assertSee('Hamza DJ')->assertSee('DJ · oriental &amp; chaâbi', false)->assertSee('Une ambiance de folie.')
            ->assertSee('https://www.instagram.com/reel/C9xYz12AbCd/embed/', false)->assertSee('"@type":"Person"', false)
            ->assertDontSee('876')->assertSeeLivewire(DemandeDevis::class);
        $this->get(route('vitrine.artiste', ['langue' => 'ar', 'slug' => 'hamza-dj']))->assertOk()->assertSee('dir="rtl"', false);
        $this->get(route('vitrine.sitemap'))->assertSee(url('/en/artistes/hamza-dj'), false)->assertSee(url('/fr/programmer-mon-mariage'), false);

        $fiche->update(['visible' => false]);
        $this->get(route('vitrine.artiste', ['langue' => 'fr', 'slug' => 'hamza-dj']))->assertNotFound();
        $this->get(route('vitrine.artistes', ['langue' => 'fr']))->assertOk()->assertDontSee('Hamza DJ');
    }

    public function test_pages_photographe_limousine_et_a_propos(): void
    {
        foreach (['fr', 'ar', 'en'] as $l) {
            foreach (['photographe', 'limousine', 'apropos', 'programmer'] as $page) {
                $this->get(route('vitrine.'.$page, ['langue' => $l]))->assertOk()->assertSee(trans('vitrine.menu.artistes', [], $l));
            }
        }
        $this->get(route('vitrine.photographe', ['langue' => 'fr']))->assertSee('Pack Gold')->assertDontSee('1987')->assertSeeLivewire(DemandeDevis::class);
        $this->get(route('vitrine.limousine', ['langue' => 'fr']))->assertSee(config('queenpark.limousine.voiture'));
    }

    public function test_devis_depuis_la_page_d_une_salle_ou_d_un_artiste(): void
    {
        $fiche = app(SiteVitrine::class)->fiches()->sole();
        $this->get(route('vitrine.salle', ['langue' => 'fr', 'slug' => $fiche->slug]))->assertOk()->assertSeeLivewire(DemandeDevis::class);

        $date = today()->addMonths(3)->toDateString();
        Livewire::test(DemandeDevis::class, ['sujet' => 'salle', 'cible' => $this->ellila->id])
            ->set('nom', 'Amira')->set('telephone', '22 333 444')->set('date', $date)->set('invites', '350')
            ->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true);
        $p = Prospect::sole();
        $this->assertSame([$this->ellila->id, 350, $date], [$p->id_salle, $p->nombre_invites, $p->date_souhaitee->toDateString()]);
        $this->assertStringContainsString('Origine : Page de la salle Ellila Ersi', $p->notes);

        Livewire::test(DemandeDevis::class, ['sujet' => 'artiste', 'cible' => $this->hamza->id])
            ->set('nom', 'Karim')->set('telephone', '22 555 666')->call('envoyer')->assertSet('envoye', true);
        $notes = Prospect::latest('id')->first()->notes;
        $this->assertStringContainsString('Artiste souhaité : Hamza DJ', $notes);
        $this->assertStringContainsString('Services : Artistes', $notes);

        Livewire::test(DemandeDevis::class, ['sujet' => 'limousine'])->call('envoyer')->assertHasErrors(['nom', 'telephone']);
        // Robot : rien d'enregistré
        Livewire::test(DemandeDevis::class, ['sujet' => 'photographe'])->set('nom', 'Bot')->set('telephone', '22111222')->set('site_web', 'x')->call('envoyer')->assertSet('envoye', true);
        $this->assertSame(2, Prospect::count());
    }

    public function test_simulateur_programmer_mon_mariage(): void
    {
        $this->photoHamza();
        app(SiteVitrine::class)->fiches()->sole()->update(['espace' => 'interieur']);
        $jardin = Salle::factory()->create(['nom' => 'Les Jardins', 'active' => true]);
        app(SiteVitrine::class)->fiches();
        VitrineSalle::where('id_salle', $jardin->id)->update(['espace' => 'plein_air']);
        $pack = PackPhoto::sole();
        $date = today()->addMonths(4)->toDateString();
        // Ellila déjà prise en soirée et en journée ce jour-là, les Jardins restent libres
        Reservation::factory()->le($date)->create(['service_id' => $this->ellila->id, 'heure_debut' => '12:00:00', 'heure_fin' => '23:59:00']);

        $t = Livewire::test(Programmer::class)->assertSet('etape', 0)->call('commencer')->assertSet('etape', 1);
        $t->call('suivant')->assertHasErrors('quand')->assertSet('etape', 1);
        $t->set('quand', 'date')->set('date', $date)->assertSet('dateLibre', true)->call('suivant')->assertHasNoErrors()->assertSet('etape', 2);

        // Plein air : seules les salles en plein air (ou sans espace renseigné) sont proposées
        $t->set('espace', 'plein_air')->assertSee('Les Jardins')->assertDontSee('Ellila Ersi');
        $t->set('salle', (string) $jardin->id)->call('suivant')->assertSet('etape', 3);
        $t->call('suivant')->assertHasErrors('moments');
        $this->assertMatchesRegularExpression('/Réception.*16h – 19h.*Soirée.*21h – minuit/su', $t->html());
        $t->set('moments', ['contrat'])->call('suivant')->assertHasErrors('moments.0')->assertSet('etape', 3)
            ->set('moments', ['f'.\DB::table('tarif_formules')->where('nom', 'Soirée')->value('id')])->call('suivant')->assertSet('etape', 4);
        $t->set('invites', 320)->call('suivant')->assertSet('etape', 5);
        $t->set('troupe', true)->set('artistes', [(string) $this->hamza->id])->call('suivant')->assertSet('etape', 6);
        // Photographe et limousine : deux étapes séparées
        $t->set('photographe', true)->set('pack', (string) $pack->id)->call('suivant')->assertSet('etape', 7);
        $t->set('limousine', false)->call('suivant')->assertSet('etape', 8);
        $t->call('suivant')->assertHasErrors(['nom', 'telephone']);
        $t->set('nom', 'Sami & Rim')->set('telephone', '+216 22 444 555')->call('suivant')->assertSet('etape', 9)
            ->assertSee('Hamza DJ')->assertSee('320');

        // Retour en arrière depuis le récapitulatif, puis envoi
        $t->call('allerA', 4)->assertSet('etape', 4)->set('invites', 350);
        foreach (range(4, 8) as $_) {
            $t->call('suivant');
        }
        $t->assertSet('etape', 9)->call('envoyer')->assertHasNoErrors()->assertSet('envoye', true);

        $p = Prospect::sole();
        $this->assertSame([SiteVitrine::SOURCE, 'nouveau', $jardin->id, 350, $date, 'Mariage'], [$p->source, $p->statut, $p->id_salle, $p->nombre_invites, $p->date_souhaitee->toDateString(), $p->type_evenement]);
        foreach (['Origine : Simulateur « Programmer mon mariage »', '(au moins une salle libre ce jour-là)', 'Espace : En plein air', 'Salle souhaitée : Les Jardins',
            'Moments : Soirée (21h – minuit)', 'Invités : environ 350', 'Troupe musicale : oui', 'Artistes souhaités : Hamza DJ', 'Photographe : oui (Pack Gold)', 'Limousine : non'] as $ligne) {
            $this->assertStringContainsString($ligne, $p->notes);
        }
    }

    public function test_simulateur_periode_et_etapes_protegees(): void
    {
        $t = Livewire::test(Programmer::class)->call('commencer')->set('quand', 'periode')->set('annee', (string) (today()->year + 1))->call('suivant')->assertHasErrors('mois');
        $t->set('mois', '6')->call('suivant')->assertHasNoErrors()->assertSet('etape', 2);
        // On ne saute pas d'étape : « allerA » ne va qu'en arrière
        $t->call('allerA', 7)->assertSet('etape', 2);
        // Envoyer sans avoir tout rempli ramène à la première étape incomplète
        $t->call('envoyer')->assertHasErrors('espace')->assertSet('etape', 2)->assertSet('envoye', false);
        $this->assertSame(0, Prospect::count());
    }

    public function test_administration_artistes_medias_et_espace(): void
    {
        $admin = Utilisateur::factory()->avecPermissions('vitrine')->create();
        $this->actingAs(Utilisateur::factory()->avecPermissions('salle')->create());
        Livewire::test(AdminMedias::class, ['cible' => 'limousine'])->assertForbidden();

        $this->actingAs($admin)->get(route('site-vitrine', ['onglet' => 'artistes']))->assertOk()->assertSee('Hamza DJ');
        Livewire::actingAs($admin)->test(AdminArtistes::class)
            ->set('fiche.slug', 'Pas Bon')->call('enregistrer')->assertHasErrors('fiche.slug')
            ->set('fiche.slug', 'dj-hamza')->set('fiche.style_ar', 'دي جي')->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(['dj-hamza', 'دي جي'], [VitrineArtiste::sole()->slug, VitrineArtiste::sole()->style_ar]);

        $m = Livewire::actingAs($admin)->test(AdminMedias::class, ['cible' => 'artiste-'.$this->hamza->id])
            ->set('lien', 'https://vm.tiktok.com/ZMabc/')->call('ajouterVideo')->assertHasErrors('lien')
            ->set('lien', 'https://www.tiktok.com/@qp/video/7312345678901234567')->call('ajouterVideo')->assertHasNoErrors()
            ->set('lien', 'https://www.tiktok.com/@autre/video/7312345678901234567')->call('ajouterVideo')->assertHasErrors('lien') // déjà là
            ->set('lien', 'https://youtu.be/dQw4w9WgXcQ')->call('ajouterVideo');
        [$a, $b] = VitrineMedia::orderBy('ordre')->get()->all();
        $this->assertSame(['tiktok', 'youtube'], [$a->reseau, $b->reseau]);
        $m->call('deplacer', $b->id, -1);
        $this->assertSame('youtube', VitrineMedia::orderBy('ordre')->first()->reseau);
        $m->call('supprimer', $a->id);
        $this->assertSame(1, VitrineMedia::count());
        Livewire::actingAs($admin)->test(AdminMedias::class, ['cible' => 'n-importe'])->assertNotFound();

        Livewire::actingAs($admin)->test(Admin::class)->set('fiche.espace', 'mixte')->call('enregistrerFiche')->assertHasNoErrors();
        $this->assertSame('mixte', VitrineSalle::sole()->espace);
        Livewire::actingAs($admin)->test(Admin::class)->set('fiche.espace', 'cave')->call('enregistrerFiche')->assertHasErrors('fiche.espace');
    }
}
