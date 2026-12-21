<?php

namespace Tests\Feature\Vitrine;

use App\Livewire\SiteVitrine\Blog;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrineArticle;
use App\Services\Meta\Assistant;
use App\Services\Meta\Graph;
use App\Services\Vitrine\PhotosVitrine;
use App\Services\Vitrine\RedacteurBlog;
use App\Services\WhatsApp\Reglages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** 🌐 Blog du site vitrine : rédaction (avec brouillon de l'IA), publication, langues, aperçu, Google. */
class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('vitrine');
        Storage::fake('reglages');
        Reglages::oublier();
    }

    private function article(array $champs = []): VitrineArticle
    {
        return VitrineArticle::create($champs + [
            'slug' => 'planning-mariage', 'type' => 'guide', 'titre_fr' => 'Le planning du mariage', 'resume_fr' => 'Tout le planning.',
            'contenu_fr' => "Intro.\n\n## Six mois avant\n\n- Choisir la salle\n- **Réserver** la troupe\n\n<script>alert(1)</script>",
            'publie' => true, 'publie_le' => now()->subDay(),
        ]);
    }

    public function test_l_equipe_ecrit_et_publie_un_article(): void
    {
        $admin = Utilisateur::factory()->avecPermissions(['vitrine'])->create();
        $salle = Salle::factory()->create(['nom' => 'Ellila Ersi', 'active' => true]);
        Livewire::actingAs($admin)->test(Blog::class)
            ->call('nouveau', 0)->assertSet('form.titre_fr', Blog::SUGGESTIONS[0][1])->assertSet('form.titre_ar', Blog::SUGGESTIONS[0][2])
            ->set('form.contenu_fr', "## Avant\n\nTexte.")->set('form.id_salle', (string) $salle->id)->set('form.publie', true)
            ->call('enregistrer')->assertHasNoErrors()
            ->set('couverture', UploadedFile::fake()->image('couv.jpg', 1200, 800))
            ->set('photos', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);

        $a = VitrineArticle::sole();
        $this->assertSame('organiser-un-mariage-tunisien-le-planning-de-a-a-z', $a->slug);
        $this->assertTrue($a->estEnLigne());
        $this->assertSame($salle->id, $a->id_salle);
        $this->assertNotNull($a->image);
        Storage::disk('vitrine')->assertExists($a->image);
        $this->assertSame(2, $a->photos()->count());
        // L'arabe n'a qu'un titre : pas encore publié dans cette langue
        $this->assertSame(['fr'], $a->langues());

        // Le français est obligatoire
        Livewire::actingAs($admin)->test(Blog::class)->call('nouveau')->call('enregistrer')
            ->assertHasErrors(['form.titre_fr', 'form.contenu_fr']);
        // Réservé à ceux qui gèrent le site
        Livewire::actingAs(Utilisateur::factory()->avecPermissions(['crm'])->create(['role' => 'commercial']))->test(Blog::class)->assertForbidden();
    }

    public function test_pages_publiques_et_langues(): void
    {
        $a = $this->article();
        $this->get(route('vitrine.blog', ['langue' => 'fr']))->assertOk()->assertSee('Le planning du mariage')->assertSee('"@type":"Blog"', false);
        $this->get(route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]))->assertOk()
            ->assertSee('<h2>Six mois avant</h2>', false)->assertSee('<strong>Réserver</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('"@type":"BlogPosting"', false)
            ->assertDontSee('rel="alternate" hreflang="ar"', false);
        // Pas traduit en arabe : renvoi vers le français, et absent de la liste arabe
        $this->get(route('vitrine.article', ['langue' => 'ar', 'slug' => $a->slug]))->assertRedirect(route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]));
        $this->get(route('vitrine.blog', ['langue' => 'ar']))->assertOk()->assertDontSee('Le planning du mariage');

        $a->update(['titre_ar' => 'برنامج العرس', 'contenu_ar' => 'نص المقال.']);
        $this->get(route('vitrine.article', ['langue' => 'ar', 'slug' => $a->slug]))->assertOk()->assertSee('برنامج العرس')
            ->assertDontSee('lecteurArticle', false)->assertDontSee('استمع إلى المقال');
        $this->get(route('vitrine.blog', ['langue' => 'ar']))->assertSee('برنامج العرس');

        // Lecture vocale et partage : le lien partagé est l'adresse publique de l'article dans sa langue
        $url = urlencode(route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]));
        $this->get(route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]))
            ->assertSee("lecteurArticle('fr')", false)->assertSee("Écouter l'article")
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.$url, false)
            ->assertSee('https://wa.me/?text=', false)->assertSee('Copier le lien');

        // Plan du site et llms.txt
        $this->get(route('vitrine.sitemap'))->assertOk()
            ->assertSee(route('vitrine.article', ['langue' => 'ar', 'slug' => $a->slug]))
            ->assertDontSee(route('vitrine.article', ['langue' => 'en', 'slug' => $a->slug]));
        $this->get(route('vitrine.llms'))->assertSee('Le planning du mariage');
        // Lien dans le pied de page
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee(route('vitrine.blog', ['langue' => 'fr']));
    }

    public function test_apercu_de_partage_en_jpeg_1200x630(): void
    {
        // La couverture est enregistrée en WebP : Facebook et WhatsApp reçoivent une copie JPEG au bon format
        $couverture = app(PhotosVitrine::class)->ecrire(UploadedFile::fake()->image('couv.jpg', 1600, 1000), 'blog_1');
        $a = $this->article(['image' => $couverture]);
        $copie = 'partage_'.pathinfo($couverture, PATHINFO_FILENAME).'.jpg';

        $this->get(route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]))->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('uploads/vitrine/'.$copie).'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta name="twitter:image" content="'.asset('uploads/vitrine/'.$copie).'">', false);
        Storage::disk('vitrine')->assertExists($copie);
        $taille = getimagesize(Storage::disk('vitrine')->path($copie));
        $this->assertSame([1200, 630, IMAGETYPE_JPEG], [$taille[0], $taille[1], $taille[2]]);

        // La copie disparaît avec la photo
        app(PhotosVitrine::class)->effacerFichier($couverture);
        Storage::disk('vitrine')->assertMissing($copie);
    }

    public function test_brouillon_et_programme_invisibles_sauf_apercu(): void
    {
        $brouillon = $this->article(['publie' => false]);
        $this->get(route('vitrine.article', ['langue' => 'fr', 'slug' => $brouillon->slug]))->assertNotFound();
        $this->get(route('vitrine.blog', ['langue' => 'fr']))->assertDontSee('Le planning du mariage');
        $this->get(URL::temporarySignedRoute('vitrine.article', now()->addDay(), ['langue' => 'fr', 'slug' => $brouillon->slug]))
            ->assertOk()->assertSee(__('vitrine.blog.apercu', [], 'fr'));

        $brouillon->update(['publie' => true, 'publie_le' => now()->addWeek()]);
        $this->get(route('vitrine.article', ['langue' => 'fr', 'slug' => $brouillon->slug]))->assertNotFound();
        $this->get(route('vitrine.sitemap'))->assertDontSee('planning-mariage');
    }

    public function test_brouillon_ecrit_par_l_ia(): void
    {
        Graph::enregistrer(['cle_ia' => 'cle'] + Graph::reglages());
        $recu = new \ArrayObject;
        $this->app->instance(RedacteurBlog::class, new class(app(Assistant::class), $recu) extends RedacteurBlog
        {
            public function __construct(Assistant $a, private \ArrayObject $recu)
            {
                parent::__construct($a);
            }

            protected function appeler(array $system, string $consigne, array $format): object
            {
                $this->recu['system'] = $system;
                $this->recu['consigne'] = $consigne;
                $p = fn ($t) => ['titre' => $t, 'resume' => 'Résumé '.$t, 'contenu' => "## Partie\n\nTexte ".$t];

                return (object) ['stopReason' => 'end_turn', 'content' => [(object) ['type' => 'text', 'text' => json_encode(['fr' => $p('Guide'), 'ar' => $p('دليل'), 'en' => $p('Guide EN')])]]];
            }
        });

        $admin = Utilisateur::factory()->avecPermissions(['vitrine'])->create();
        Livewire::actingAs($admin)->test(Blog::class)->call('nouveau', 2)->set('notesIa', 'Insister sur le parking')
            ->call('brouillonIa')->assertHasNoErrors()
            ->assertSet('form.titre_ar', 'دليل')->assertSet('form.contenu_en', "## Partie\n\nTexte Guide EN")
            ->call('enregistrer')->assertHasNoErrors();
        $this->assertSame(['fr', 'ar', 'en'], VitrineArticle::sole()->langues());
        $this->assertFalse(VitrineArticle::sole()->publie); // rien n'est publié sans l'équipe
        $this->assertStringContainsString('Aucun prix', $recu['system'][0]['text']);
        $this->assertStringContainsString('Insister sur le parking', $recu['consigne']);
    }
}
