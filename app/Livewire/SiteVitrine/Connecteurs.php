<?php

namespace App\Livewire\SiteVitrine;

use App\Services\Vitrine\Connecteurs as Service;
use Livewire\Component;

/** 🌐 Site vitrine → Connecteurs & SEO : Google Search Console, Bing, Google Analytics, fiche et avis Google. */
class Connecteurs extends Component
{
    /** clé => valeur saisie */
    public array $valeurs = [];

    public function mount(): void
    {
        $this->authorize('vitrine');
        $this->valeurs = array_map(fn ($v) => (string) $v, Service::valeurs());
    }

    public function enregistrer(): void
    {
        $this->authorize('vitrine');
        foreach (array_keys(Service::CHAMPS) as $cle) {
            $this->valeurs[$cle] = (string) Service::nettoyer($cle, $this->valeurs[$cle] ?? null);
        }
        $this->validate(Service::regles(), [
            'valeurs.*.regex' => 'Ce code ne ressemble pas à celui donné par le service : recopiez-le, ou collez la balise entière.',
            'valeurs.ga4.regex' => "L'ID de mesure commence par « G- » (ex. : G-AB12CD34EF).",
            'valeurs.*.url' => 'Le lien doit commencer par https://',
        ], collect(Service::CHAMPS)->mapWithKeys(fn ($c, $cle) => ["valeurs.$cle" => $c[0]])->all());

        Service::enregistrer(array_map(fn ($v) => $v === '' ? null : $v, $this->valeurs));
        session()->flash('succes', 'Connecteurs enregistrés. Ils sont actifs tout de suite sur le site.');
    }

    public function render()
    {
        return view('livewire.site-vitrine.connecteurs', [
            'liens' => [
                ['Plan du site (sitemap)', route('vitrine.sitemap'), 'À déclarer dans Search Console et Bing Webmaster Tools → Sitemaps.'],
                ['robots.txt', route('vitrine.robots'), 'Site public ouvert, back-office fermé aux robots.'],
                ['llms.txt', route('vitrine.llms'), 'Fiche de Queen Park pour les moteurs IA (ChatGPT, Perplexity, Gemini…).'],
            ],
            'outils' => [
                ['Google Search Console', 'https://search.google.com/search-console'],
                ['Bing Webmaster Tools', 'https://www.bing.com/webmasters'],
                ['Google Analytics', 'https://analytics.google.com'],
                ['Google Business Profile', 'https://business.google.com'],
                ['Test des résultats enrichis', 'https://search.google.com/test/rich-results?url='.urlencode(route('vitrine.accueil', ['langue' => 'fr']))],
            ],
            'noindex' => config('queenpark.vitrine.noindex'),
        ]);
    }
}
