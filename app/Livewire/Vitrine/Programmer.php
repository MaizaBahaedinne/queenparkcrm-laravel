<?php

namespace App\Livewire\Vitrine;

use App\Models\PackPhoto;
use App\Services\Tarifs\GrilleTarifaire;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 🌐 « Programmer mon mariage chez Queen Park » : un simulateur en quelques questions pour comprendre le projet
 * des mariés (date ou période, intérieur ou plein air, moments, invités, ambiance, photographe, limousine).
 * À la fin, la demande devient un prospect « nouveau » du CRM (source « Site web ») avec toutes les réponses,
 * que l'équipe traite ensuite (appel, devis).
 */
#[Layout('layouts.vitrine', ['transparent' => false])]
class Programmer extends Component
{
    use AvecLangue, ProtegeLesDemandes;

    /** Étapes dans l'ordre ; 0 = accueil, count + 1 = récapitulatif. */
    public const ETAPES = ['quand', 'lieu', 'moments', 'invites', 'animation', 'photographe', 'limousine', 'coordonnees'];

    public const MOMENTS = ['contrat' => 'bi-pen-fill', 'reception' => 'bi-cup-hot', 'diner' => 'bi-fork-knife', 'soiree' => 'bi-moon-stars-fill'];

    public const ESPACES = ['interieur' => 'bi-buildings-fill', 'plein_air' => 'bi-tree-fill', 'indifferent' => 'bi-suit-heart-fill'];

    #[Locked]
    public int $etape = 0;

    #[Locked]
    public bool $envoye = false;

    public string $quand = '';

    public string $date = '';

    public string $mois = '';

    public string $annee = '';

    public string $espace = '';

    public string $salle = '';

    /** @var list<string> */
    public array $moments = [];

    public int $invites = 250;

    public bool $troupe = false;

    /** @var list<string> ids des artistes choisis */
    public array $artistes = [];

    public bool $photographe = false;

    public string $pack = '';

    public bool $limousine = false;

    public string $nom = '';

    public string $telephone = '';

    public string $email = '';

    public string $message = '';

    public function mount(): void
    {
        $this->annee = (string) today()->year;
    }

    public function commencer(): void
    {
        $this->etape = 1;
    }

    public function suivant(SiteVitrine $site): void
    {
        if ($this->etape >= 1 && $this->etape <= count(self::ETAPES)) {
            $this->validerEtape(self::ETAPES[$this->etape - 1], $site);
        }
        $this->etape = min($this->etape + 1, count(self::ETAPES) + 1);
    }

    public function precedent(): void
    {
        $this->resetValidation();
        $this->etape = max(0, $this->etape - 1);
    }

    /** Revenir sur une étape déjà faite (bouton « Modifier » du récapitulatif). */
    public function allerA(int $etape): void
    {
        if ($etape >= 1 && $etape < $this->etape) {
            $this->resetValidation();
            $this->etape = $etape;
        }
    }

    /** Choisir une période vide la date, et inversement. */
    public function updatedQuand(): void
    {
        $this->resetValidation();
        if ($this->quand !== 'date') {
            $this->date = '';
        }
        if ($this->quand !== 'periode') {
            $this->mois = '';
        }
    }

    /** Une salle qui ne correspond plus à l'espace choisi est oubliée. */
    public function updatedEspace(SiteVitrine $site): void
    {
        if ($this->salle !== '' && ! $this->sallesProposees($site)->contains('id_salle', (int) $this->salle)) {
            $this->salle = '';
        }
    }

    public function updatedPhotographe(): void
    {
        if (! $this->photographe) {
            $this->pack = '';
        }
    }

    public function envoyer(SiteVitrine $site): void
    {
        foreach (self::ETAPES as $i => $cle) {
            try {
                $this->validerEtape($cle, $site);
            } catch (ValidationException $e) {
                $this->etape = $i + 1;

                throw $e;
            }
        }
        if (! $this->demandeAutorisee()) {
            if ($this->getErrorBag()->has('telephone')) {
                $this->etape = array_search('coordonnees', self::ETAPES, true) + 1;
            } else {
                $this->envoye = true;
            }

            return;
        }

        $services = array_keys(array_filter(['troupe' => $this->troupe, 'artistes' => $this->artistes !== [], 'photographe' => $this->photographe, 'limousine' => $this->limousine]));
        $site->demanderDevis([
            'nom' => trim($this->nom), 'telephone' => trim($this->telephone), 'email' => trim($this->email) ?: null, 'evenement' => 'mariage',
            'date' => $this->quand === 'date' ? $this->date : null,
            'id_salle' => $this->salle !== '' ? (int) $this->salle : null,
            'invites' => $this->invites,
            'services' => $services,
            'message' => trim($this->message),
            'origine' => 'Simulateur « Programmer mon mariage »',
            'details' => $this->lignesPourLEquipe($site),
        ], $this->langue);
        $this->envoye = true;
    }

    public function recommencer(): void
    {
        $this->reset();
        $this->mount();
        $this->mountAvecLangue();
    }

    /** Salles proposées pour l'espace choisi (une salle sans espace renseigné est toujours proposée). */
    public function sallesProposees(SiteVitrine $site)
    {
        $voulus = ['interieur' => ['interieur', 'mixte'], 'plein_air' => ['plein_air', 'mixte']][$this->espace] ?? null;

        return $site->salles()->filter(fn ($s) => ! $voulus || ! $s->espace || in_array($s->espace, $voulus, true))->values();
    }

    /**
     * Les moments proposés : les formules de la grille tarifaire (Réception, Soirée…, avec leurs heures, sans prix),
     * ou à défaut les moments fixes (contrat, réception, dîner, soirée).
     *
     * @return array<string, array{nom: string, texte: string, icone: string}>
     */
    #[Computed]
    public function momentsProposes(): array
    {
        return $this->listeMoments(app()->getLocale());
    }

    /** @return array<string, array{nom: string, texte: string, icone: string}> */
    private function listeMoments(string $langue): array
    {
        $formules = app(GrilleTarifaire::class)->formules();
        if ($formules->isEmpty()) {
            return collect(self::MOMENTS)->map(fn ($icone, $cle) => ['nom' => (string) trans("vitrine.programmer.moments.$cle", [], $langue),
                'texte' => (string) trans("vitrine.programmer.moments.{$cle}_texte", [], $langue), 'icone' => $icone])->all();
        }

        return $formules->mapWithKeys(function ($f) use ($langue) {
            [$debut, $fin] = [substr((string) $f->heure_debut, 0, 5), substr((string) $f->heure_fin, 0, 5)];
            $icone = match (true) {
                $debut < '15:00' => 'bi-sun-fill',
                $debut < '19:00' => 'bi-cup-hot',
                default => 'bi-moon-stars-fill',
            };

            return ['f'.$f->id => ['nom' => (string) $f->nom, 'icone' => $icone,
                'texte' => SiteVitrine::heure($debut, $langue).' – '.SiteVitrine::heure($fin, $langue)]];
        })->all();
    }

    /** Les moments choisis, en clair : « Soirée (21h – minuit) ». */
    private function texteMoments(string $langue): string
    {
        $liste = $this->listeMoments($langue);

        return collect($this->moments)->filter(fn ($m) => isset($liste[$m]))
            ->map(fn ($m) => $liste[$m]['nom'].(str_starts_with($m, 'f') ? ' ('.$liste[$m]['texte'].')' : ''))->join(', ');
    }

    /** Date précise choisie : au moins une salle libre (journée ou soirée) ? null si pas de date valable. */
    #[Computed]
    public function dateLibre(): ?bool
    {
        if ($this->quand !== 'date' || SiteVitrine::controlerDate($this->date) !== 'ok') {
            return null;
        }

        return collect(app(SiteVitrine::class)->disponibilites($this->date))->contains(fn ($r) => in_array(true, $r['creneaux'], true));
    }

    /** @return array<int, string> numéro du mois => nom dans la langue */
    public function nomsDesMois(): array
    {
        $locale = $this->langue === 'ar' ? 'ar_TN' : $this->langue;

        return collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => Carbon::create(2000, $m, 1)->locale($locale)->translatedFormat('F')])->all();
    }

    /** Résumé lisible des réponses, dans la langue du visiteur : étape => [libellé, valeur]. */
    public function resume(SiteVitrine $site): array
    {
        $t = fn ($k, $r = []) => __("vitrine.programmer.$k", $r);
        $artistes = $site->artistes()->whereIn('id_artiste', array_map('intval', $this->artistes))->map(fn ($a) => $a->artiste->nom)->values()->all();
        $pack = $this->pack !== '' ? PackPhoto::find((int) $this->pack)?->nom : null;

        return [
            1 => [$t('recap.date'), $this->texteQuand($this->langue)],
            2 => [$t('recap.lieu'), collect([$this->espace ? $t('lieu.'.$this->espace) : null, $this->salle !== '' ? $site->salles()->firstWhere('id_salle', (int) $this->salle)?->salle->nom : null])->filter()->join(' · ')],
            3 => [$t('recap.moments'), $this->texteMoments($this->langue)],
            4 => [$t('recap.invites'), $this->invites.' '.$t('invites.unite')],
            5 => [$t('recap.animation'), collect([$this->troupe ? $t('animation.troupe') : null, ...$artistes])->filter()->join(', ')],
            6 => [$t('recap.photographe'), $this->photographe ? $t('extras.oui').($pack ? " ($pack)" : '') : $t('extras.non')],
            7 => [$t('recap.limousine'), $this->limousine ? $t('extras.oui') : $t('extras.non')],
        ];
    }

    public function render(SiteVitrine $site)
    {
        return view('livewire.vitrine.programmer', [
            'total' => count(self::ETAPES),
            'salles' => $this->sallesProposees($site),
            'listeArtistes' => $site->artistes(),
            'packs' => PackPhoto::orderBy('ordre')->orderBy('id')->get(),
            'nomsMois' => $this->nomsDesMois(),
            'resume' => $this->etape > 1 ? $this->resume($site) : [],
        ])->title(__('vitrine.programmer.titre'));
    }

    private function validerEtape(string $cle, SiteVitrine $site): void
    {
        $annees = range(today()->year, today()->year + SiteVitrine::MAX_ANNEES);
        match ($cle) {
            'quand' => $this->validate([
                'quand' => ['required', Rule::in(['date', 'periode', 'indecis'])],
                'date' => [Rule::requiredIf($this->quand === 'date'), 'nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.today()->addYears(SiteVitrine::MAX_ANNEES)->toDateString()],
                'mois' => [Rule::requiredIf($this->quand === 'periode'), 'nullable', 'integer', 'between:1,12',
                    function ($attr, $valeur, $echec) {
                        if ($this->quand === 'periode' && (int) $this->annee === today()->year && (int) $valeur < today()->month) {
                            $echec(__('vitrine.erreurs.date'));
                        }
                    }],
                'annee' => [Rule::requiredIf($this->quand === 'periode'), 'nullable', Rule::in(array_map('strval', $annees))],
            ], ['quand.*' => __('vitrine.programmer.erreurs.quand'), 'date.*' => __('vitrine.erreurs.date'), 'mois.required' => __('vitrine.programmer.erreurs.quand'), 'mois.integer' => __('vitrine.programmer.erreurs.quand'), 'mois.between' => __('vitrine.programmer.erreurs.quand'), 'annee.*' => __('vitrine.programmer.erreurs.quand')]),
            'lieu' => $this->validate([
                'espace' => ['required', Rule::in(array_keys(self::ESPACES))],
                'salle' => ['nullable', Rule::in($site->salles()->pluck('id_salle')->map(fn ($id) => (string) $id)->all())],
            ], ['espace.*' => __('vitrine.programmer.erreurs.lieu'), 'salle.*' => __('vitrine.programmer.erreurs.lieu')]),
            'moments' => $this->validate(['moments' => ['required', 'array', 'min:1'], 'moments.*' => [Rule::in(array_keys($this->momentsProposes))]],
                ['moments.*' => __('vitrine.programmer.erreurs.moments'), 'moments.*.*' => __('vitrine.programmer.erreurs.moments')]),
            'invites' => $this->validate(['invites' => ['required', 'integer', 'min:10', 'max:5000']], ['invites.*' => __('vitrine.erreurs.invites')]),
            'animation' => $this->validate(['troupe' => ['boolean'], 'artistes' => ['array'], 'artistes.*' => [Rule::in($site->artistes()->pluck('id_artiste')->map(fn ($id) => (string) $id)->all())]]),
            'photographe' => $this->validate(['photographe' => ['boolean'], 'pack' => ['nullable', Rule::in(PackPhoto::pluck('id')->map(fn ($id) => (string) $id)->all())]]),
            'limousine' => $this->validate(['limousine' => ['boolean']]),
            'coordonnees' => $this->validate($this->reglesCoordonnees() + ['message' => ['nullable', 'string', 'max:1500']],
                $this->messagesCoordonnees() + ['message.*' => __('vitrine.erreurs.message')]),
        };
    }

    private function texteQuand(string $langue): string
    {
        $locale = $langue === 'ar' ? 'ar_TN' : $langue;

        return match ($this->quand) {
            'date' => SiteVitrine::controlerDate($this->date) ? Carbon::parse($this->date)->locale($locale)->translatedFormat('l j F Y') : '',
            'periode' => $this->mois !== '' ? Carbon::create((int) $this->annee, (int) $this->mois, 1)->locale($locale)->translatedFormat('F Y') : '',
            'indecis' => (string) trans('vitrine.programmer.recap.a_definir', [], $langue),
            default => '',
        };
    }

    /** Les réponses écrites pour l'équipe (en français), une par ligne, dans la fiche du prospect. */
    private function lignesPourLEquipe(SiteVitrine $site): array
    {
        $fr = fn ($k) => (string) trans("vitrine.programmer.$k", [], 'fr');
        $libre = $this->dateLibre;
        $artistes = $site->artistes()->whereIn('id_artiste', array_map('intval', $this->artistes))->map(fn ($a) => $a->artiste->nom)->values();
        $pack = $this->pack !== '' ? PackPhoto::find((int) $this->pack)?->nom : null;
        $salle = $this->salle !== '' ? $site->salles()->firstWhere('id_salle', (int) $this->salle)?->salle->nom : null;

        return array_values(array_filter([
            match ($this->quand) {
                'date' => 'Date : '.$this->texteQuand('fr').($libre === null ? '' : ($libre ? ' (au moins une salle libre ce jour-là)' : ' (toutes les salles déjà réservées ce jour-là)')),
                'periode' => 'Période : '.$this->texteQuand('fr'),
                default => 'Date : pas encore décidée',
            },
            'Espace : '.$fr('lieu.'.$this->espace),
            $salle ? 'Salle souhaitée : '.$salle : null,
            'Moments : '.$this->texteMoments('fr'),
            'Invités : environ '.$this->invites,
            'Troupe musicale : '.($this->troupe ? 'oui' : 'non'),
            $artistes->isNotEmpty() ? 'Artistes souhaités : '.$artistes->join(', ') : null,
            'Photographe : '.($this->photographe ? 'oui'.($pack ? " ($pack)" : '') : 'non'),
            'Limousine : '.($this->limousine ? 'oui' : 'non'),
        ]));
    }
}
