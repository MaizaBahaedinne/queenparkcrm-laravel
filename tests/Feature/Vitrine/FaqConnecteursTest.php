<?php

namespace Tests\Feature\Vitrine;

use App\Livewire\SiteVitrine\Connecteurs;
use App\Livewire\SiteVitrine\Faq;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Models\VitrineFaq;
use App\Models\VitrineReglage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FaqConnecteursTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Salle::factory()->create(['nom' => 'Soltana', 'active' => true]);
        $this->admin = Utilisateur::factory()->avecPermissions(['vitrine'])->create();
    }

    public function test_faq_geree_dans_l_administration_puis_publiee(): void
    {
        // Sans question : pas de lien dans le pied de page ni dans le sitemap
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertDontSee(route('vitrine.faq', ['langue' => 'fr']), false);
        $this->get(route('vitrine.sitemap'))->assertDontSee('/fr/faq', false);

        $t = Livewire::actingAs($this->admin)->test(Faq::class)
            ->call('nouvelle', 'Y a-t-il un parking pour les invités ?')->assertSet('form.question_fr', 'Y a-t-il un parking pour les invités ?')
            ->call('enregistrer')->assertHasErrors(['form.reponse_fr' => 'required'])
            ->set('form.reponse_fr', 'Oui, un grand parking gratuit.')->set('form.question_ar', 'هل يوجد موقف سيارات؟')->set('form.reponse_ar', 'نعم، موقف مجاني.')
            ->call('enregistrer')->assertHasNoErrors()->assertSet('edition', null);
        $t->call('nouvelle')->set('form.question_fr', 'Quels sont vos tarifs ?')->set('form.reponse_fr', 'Sur devis.')->call('enregistrer');
        $this->assertSame(['Y a-t-il un parking pour les invités ?', 'Quels sont vos tarifs ?'], VitrineFaq::orderBy('ordre')->pluck('question_fr')->all());

        // Réordonner, masquer
        $tarifs = VitrineFaq::where('question_fr', 'Quels sont vos tarifs ?')->first();
        $t->call('deplacer', $tarifs->id, -1);
        $this->assertSame($tarifs->id, VitrineFaq::orderBy('ordre')->first()->id);

        // Page publique : question, réponse, FAQPage ; l'arabe traduit, l'anglais retombe sur le français
        $this->get(route('vitrine.faq', ['langue' => 'fr']))->assertOk()
            ->assertSeeInOrder(['Quels sont vos tarifs ?', 'Y a-t-il un parking pour les invités ?'])
            ->assertSee('"@type":"FAQPage"', false)->assertSee('"text":"Oui, un grand parking gratuit."', false);
        $this->get(route('vitrine.faq', ['langue' => 'ar']))->assertSee('هل يوجد موقف سيارات؟');
        $this->get(route('vitrine.faq', ['langue' => 'en']))->assertSee('Y a-t-il un parking pour les invités ?');
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertSee(route('vitrine.faq', ['langue' => 'fr']), false);
        $this->get(route('vitrine.sitemap'))->assertSee(url('/fr/faq'), false);
        $this->get('/llms.txt')->assertSee('## Questions fréquentes')->assertSee('### Quels sont vos tarifs ?');

        $t->call('basculer', $tarifs->id);
        $this->get(route('vitrine.faq', ['langue' => 'fr']))->assertDontSee('Quels sont vos tarifs ?');
        $t->call('supprimer', $tarifs->id);
        $this->assertSame(1, VitrineFaq::count());
    }

    public function test_connecteurs_nettoyes_valides_et_branches_sur_le_site(): void
    {
        Livewire::actingAs($this->admin)->test(Connecteurs::class)
            ->set('valeurs.ga4', 'UA-12345')->set('valeurs.avis_google', 'http://pas-securise.tn')
            ->call('enregistrer')->assertHasErrors(['valeurs.ga4', 'valeurs.avis_google'])
            ->set('valeurs.google_verification', '<meta name="google-site-verification" content="AbC_123-xyz456" />')
            ->set('valeurs.bing_verification', '0123456789ABCDEF')
            ->set('valeurs.ga4', 'g-ab12cd34ef')
            ->set('valeurs.fiche_google', 'https://maps.app.goo.gl/queenpark')
            ->set('valeurs.avis_google', 'https://g.page/r/queenpark/review')
            ->call('enregistrer')->assertHasNoErrors()
            ->assertSet('valeurs.google_verification', 'AbC_123-xyz456')->assertSet('valeurs.ga4', 'G-AB12CD34EF');

        $this->assertSame('AbC_123-xyz456', VitrineReglage::find('google_verification')->valeur);
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))
            ->assertSee('<meta name="google-site-verification" content="AbC_123-xyz456">', false)
            ->assertSee('<meta name="msvalidate.01" content="0123456789ABCDEF">', false)
            ->assertSee('googletagmanager.com/gtag/js?id=G-AB12CD34EF', false)
            ->assertSee('"hasMap":"https://maps.app.goo.gl/queenpark"', false);
        $this->get(route('vitrine.avis', ['langue' => 'fr']))->assertSee('https://g.page/r/queenpark/review', false)->assertSee('Laissez-nous un avis sur Google');

        // Préprod : pas de mesure d'audience
        config(['queenpark.vitrine.noindex' => true]);
        $this->get(route('vitrine.accueil', ['langue' => 'fr']))->assertDontSee('googletagmanager', false);
    }

    public function test_onglets_reserves_a_la_permission(): void
    {
        $autre = Utilisateur::factory()->avecPermissions(['salle'])->create();
        Livewire::actingAs($autre)->test(Faq::class)->assertForbidden();
        Livewire::actingAs($autre)->test(Connecteurs::class)->assertForbidden();
        $this->actingAs($this->admin)->get(route('site-vitrine', ['onglet' => 'connecteurs']))->assertOk()->assertSee('Google Search Console');
        $this->actingAs($this->admin)->get(route('site-vitrine', ['onglet' => 'faq']))->assertOk()->assertSee('Questions que posent souvent les futurs mariés');
    }
}
