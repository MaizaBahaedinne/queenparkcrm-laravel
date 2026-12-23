<?php

namespace App\Livewire\Tarifs;

use App\Models\Salle;
use App\Services\Tarifs\GrilleTarifaire;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 💰 Grille tarifaire des salles.
 *  - Consulter (permission « salle » ou « grille_tarifaire ») : une date → sa saison et le prix de chaque salle, par formule, options comprises.
 *  - Prix, Saisons, Formules (permission « grille_tarifaire ») : la saisie de la grille.
 */
#[Title('Grille tarifaire')]
class Grille extends Component
{
    public const ONGLETS = [
        'consulter' => ['Consulter un prix', 'bi-search'],
        'prix' => ['Prix par saison', 'bi-cash-stack'],
        'saisons' => ['Saisons & périodes', 'bi-calendar-range'],
        'formules' => ['Formules (horaires)', 'bi-clock'],
    ];

    #[Url(except: 'consulter')]
    public string $onglet = 'consulter';

    // Consulter
    #[Url(except: '')]
    public string $date = '';

    // Prix : saison affichée, ligne en cours (null fermé, 0 nouvelle)
    #[Url(as: 'saison', except: 0)]
    public int $saisonPrix = 0;

    public ?int $ligneEditee = null;

    public array $ligne = ['formule' => '', 'salles' => [], 'prix' => '', 'options' => [], 'note' => ''];

    public string $copierDepuis = '';

    // Saisons
    public array $nouvelleSaison = ['nom' => '', 'couleur' => 'rouge'];

    public array $nouvellePeriode = ['saison' => '', 'debut' => '', 'fin' => ''];

    /** Année du calendrier des saisons. */
    #[Url(as: 'annee', except: 0)]
    public int $annee = 0;

    // Formules
    public array $formules = [];

    public array $nouvelleFormule = ['nom' => '', 'debut' => '', 'fin' => ''];

    /** Formule dont on édite le planning (étapes), null = fenêtre fermée. */
    #[Locked]
    public ?int $etapesPour = null;

    /** @var list<array{nom: string, debut: string, fin: string}> */
    public array $etapes = [];

    public function mount(): void
    {
        $this->authorize('grille-consulter');
        if ($this->onglet !== 'consulter' && ! Gate::allows('grille_tarifaire')) {
            $this->onglet = 'consulter';
        }
        $this->date = $this->dateValide($this->date) ? $this->date : today()->toDateString();
        $this->annee = $this->annee >= 2000 && $this->annee <= 2100 ? $this->annee : (int) today()->year;
        $this->saisonPrix = $this->saisonPrix ?: (int) DB::table('tarif_saisons')->orderBy('id')->value('id');
        $this->chargerFormules();
    }

    private function dateValide(string $d): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
    }

    public function choisirOnglet(string $o): void
    {
        abort_unless(isset(self::ONGLETS[$o]), 404);
        $o === 'consulter' || $this->authorize('grille_tarifaire');
        $this->onglet = $o;
        $this->ligneEditee = null;
        $this->resetValidation();
    }

    private function gerer(): void
    {
        $this->authorize('grille_tarifaire');
    }

    #[Computed]
    public function salles()
    {
        return Salle::where('active', true)->orderBy('id')->get(['id', 'nom']);
    }

    #[Computed]
    public function saisons()
    {
        $periodes = DB::table('tarif_periodes')->orderBy('date_debut')->get()->groupBy('id_saison');

        return DB::table('tarif_saisons')->orderBy('id')->get()->each(fn ($s) => $s->periodes = $periodes->get($s->id, collect()));
    }

    // ─────────────── Formules ───────────────

    private function chargerFormules(): void
    {
        $this->formules = app(GrilleTarifaire::class)->formules()
            ->mapWithKeys(fn ($f) => [$f->id => ['nom' => $f->nom, 'debut' => substr($f->heure_debut, 0, 5), 'fin' => substr($f->heure_fin, 0, 5)]])->all();
    }

    private const HEURE = 'regex:/^([01]\d|2[0-3]):[0-5]\d$/';

    public function ajouterFormule(): void
    {
        $this->gerer();
        $d = $this->validate([
            'nouvelleFormule.nom' => ['required', 'string', 'max:60', Rule::unique('tarif_formules', 'nom')],
            'nouvelleFormule.debut' => ['required', self::HEURE], 'nouvelleFormule.fin' => ['required', self::HEURE],
        ], ['nouvelleFormule.nom.unique' => 'Cette formule existe déjà.'],
            ['nouvelleFormule.nom' => 'nom', 'nouvelleFormule.debut' => 'début', 'nouvelleFormule.fin' => 'fin'])['nouvelleFormule'];
        if ($d['fin'] <= $d['debut']) {
            throw ValidationException::withMessages(['nouvelleFormule.fin' => 'La fin doit être après le début (une formule ne passe pas minuit : 23:59 au plus tard).']);
        }
        DB::table('tarif_formules')->insert(['nom' => trim($d['nom']), 'heure_debut' => $d['debut'], 'heure_fin' => $d['fin'],
            'ordre' => (int) DB::table('tarif_formules')->max('ordre') + 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->reset('nouvelleFormule');
        $this->chargerFormules();
        session()->now('succes', 'Formule « '.trim($d['nom']).' » ajoutée.');
    }

    public function enregistrerFormules(): void
    {
        $this->gerer();
        $this->validate(['formules.*.nom' => ['required', 'string', 'max:60'], 'formules.*.debut' => ['required', self::HEURE], 'formules.*.fin' => ['required', self::HEURE]],
            attributes: ['formules.*.nom' => 'nom', 'formules.*.debut' => 'début', 'formules.*.fin' => 'fin']);
        foreach ($this->formules as $id => $f) {
            if ($f['fin'] <= $f['debut']) {
                throw ValidationException::withMessages(["formules.$id.fin" => 'La fin doit être après le début.']);
            }
        }
        foreach ($this->formules as $id => $f) {
            DB::table('tarif_formules')->where('id', (int) $id)->update(['nom' => trim($f['nom']), 'heure_debut' => $f['debut'], 'heure_fin' => $f['fin'], 'updated_at' => now()]);
        }
        $this->chargerFormules();
        session()->now('succes', 'Formules enregistrées.');
    }

    public function supprimerFormule(int $id): void
    {
        $this->gerer();
        DB::table('tarif_formules')->where('id', $id)->delete(); // ses prix partent avec elle
        $this->chargerFormules();
        session()->now('succes', 'Formule supprimée, avec ses prix.');
    }

    // ─────────────── Planning d'une formule (dîner, début, milieu, fin de soirée) ───────────────

    private function formuleEditee(): object
    {
        return DB::table('tarif_formules')->where('id', (int) $this->etapesPour)->first() ?? abort(404);
    }

    public function ouvrirEtapes(int $id): void
    {
        $this->gerer();
        $f = DB::table('tarif_formules')->where('id', $id)->first() ?? abort(404);
        $this->etapesPour = $id;
        $this->resetValidation();
        $enregistrees = DB::table('tarif_formule_etapes')->where('id_formule', $id)->orderBy('ordre')->get();
        $this->etapes = $enregistrees->isNotEmpty()
            ? $enregistrees->map(fn ($e) => ['nom' => $e->nom, 'debut' => substr($e->heure_debut, 0, 5), 'fin' => substr($e->heure_fin, 0, 5)])->all()
            : GrilleTarifaire::propositionEtapes($f->heure_debut, $f->heure_fin);
    }

    public function fermerEtapes(): void
    {
        $this->etapesPour = null;
        $this->etapes = [];
        $this->resetValidation();
    }

    public function proposerEtapes(): void
    {
        $this->gerer();
        $f = $this->formuleEditee();
        $this->etapes = GrilleTarifaire::propositionEtapes($f->heure_debut, $f->heure_fin);
        $this->resetValidation();
    }

    /** Nouvelle étape à la suite de la dernière (30 min, sans dépasser la fin de la formule). */
    public function ajouterEtape(): void
    {
        $this->gerer();
        $f = $this->formuleEditee();
        $min = fn (string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
        $finFormule = $min($f->heure_fin);
        $debut = min($finFormule, max($min($f->heure_debut), ...collect($this->etapes)->pluck('fin')->filter(fn ($h) => preg_match('/^\d{2}:\d{2}$/', (string) $h))->map($min)->push(0)->all()));
        $fin = min($debut + 30, $finFormule);
        [$debut, $fin] = [sprintf('%02d:%02d', intdiv($debut, 60), $debut % 60), sprintf('%02d:%02d', intdiv($fin, 60), $fin % 60)];
        if (count($this->etapes) < 12) {
            $this->etapes[] = ['nom' => '', 'debut' => $debut, 'fin' => $fin];
        }
    }

    public function retirerEtape(int $i): void
    {
        $this->gerer();
        unset($this->etapes[$i]);
        $this->etapes = array_values($this->etapes);
        $this->resetValidation();
    }

    public function enregistrerEtapes(): void
    {
        $this->gerer();
        $f = $this->formuleEditee();
        $this->validate([
            'etapes' => ['array', 'max:12'],
            'etapes.*.nom' => ['required', 'string', 'max:60'],
            'etapes.*.debut' => ['required', self::HEURE], 'etapes.*.fin' => ['required', self::HEURE],
        ], attributes: ['etapes.*.nom' => 'nom', 'etapes.*.debut' => 'début', 'etapes.*.fin' => 'fin']);

        $etapes = collect($this->etapes)->map(fn ($e) => ['nom' => trim($e['nom']), 'debut' => $e['debut'], 'fin' => $e['fin']]);
        [$min, $max] = [substr($f->heure_debut, 0, 5), substr($f->heure_fin, 0, 5)];
        foreach ($etapes as $i => $e) {
            if ($e['fin'] <= $e['debut']) {
                throw ValidationException::withMessages(["etapes.$i.fin" => 'La fin doit être après le début.']);
            }
            if ($e['debut'] < $min || $e['fin'] > $max) {
                throw ValidationException::withMessages(["etapes.$i.fin" => "Dans l'horaire de la formule : de $min à $max."]);
            }
        }
        // pas deux étapes en même temps
        $triees = $etapes->sortBy('debut')->values();
        foreach ($triees as $i => $e) {
            if ($i > 0 && $e['debut'] < $triees[$i - 1]['fin']) {
                $j = $etapes->search($e);
                throw ValidationException::withMessages(["etapes.$j.debut" => "« {$e['nom']} » commence avant la fin de « {$triees[$i - 1]['nom']} »."]);
            }
        }

        DB::transaction(function () use ($f, $triees) {
            DB::table('tarif_formule_etapes')->where('id_formule', $f->id)->delete();
            DB::table('tarif_formule_etapes')->insert($triees->map(fn ($e, $i) => ['id_formule' => $f->id, 'ordre' => $i + 1, 'nom' => $e['nom'],
                'heure_debut' => $e['debut'], 'heure_fin' => $e['fin'], 'created_at' => now(), 'updated_at' => now()])->all());
        });
        $this->fermerEtapes();
        session()->now('succes', 'Planning de la formule « '.$f->nom.' » enregistré.');
    }

    // ─────────────── Saisons & périodes ───────────────

    public function ajouterSaison(): void
    {
        $this->gerer();
        $d = $this->validate([
            'nouvelleSaison.nom' => ['required', 'string', 'max:60', Rule::unique('tarif_saisons', 'nom')],
            'nouvelleSaison.couleur' => ['required', Rule::in(array_keys(GrilleTarifaire::COULEURS))],
        ], ['nouvelleSaison.nom.unique' => 'Cette saison existe déjà.'], ['nouvelleSaison.nom' => 'nom'])['nouvelleSaison'];
        $id = DB::table('tarif_saisons')->insertGetId(['nom' => trim($d['nom']), 'couleur' => $d['couleur'], 'created_at' => now(), 'updated_at' => now()]);
        $this->reset('nouvelleSaison');
        $this->nouvellePeriode['saison'] = (string) $id;
        $this->saisonPrix = $this->saisonPrix ?: $id;
        unset($this->saisons);
        session()->now('succes', 'Saison « '.trim($d['nom']).' » ajoutée : ajoutez-lui ses périodes.');
    }

    public function supprimerSaison(int $id): void
    {
        $this->gerer();
        DB::table('tarif_saisons')->where('id', $id)->delete();
        $this->saisonPrix = $this->saisonPrix === $id ? (int) DB::table('tarif_saisons')->orderBy('id')->value('id') : $this->saisonPrix;
        unset($this->saisons);
        session()->now('succes', 'Saison supprimée, avec ses périodes et ses prix.');
    }

    public function ajouterPeriode(): void
    {
        $this->gerer();
        $d = $this->validate([
            'nouvellePeriode.saison' => ['required', Rule::exists('tarif_saisons', 'id')],
            'nouvellePeriode.debut' => ['required', 'date_format:Y-m-d'],
            'nouvellePeriode.fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:nouvellePeriode.debut'],
        ], ['nouvellePeriode.fin.after_or_equal' => 'La fin doit être le même jour ou après le début.'],
            ['nouvellePeriode.saison' => 'saison', 'nouvellePeriode.debut' => 'du', 'nouvellePeriode.fin' => 'au'])['nouvellePeriode'];
        DB::table('tarif_periodes')->insert(['id_saison' => (int) $d['saison'], 'date_debut' => $d['debut'], 'date_fin' => $d['fin']]);
        $this->nouvellePeriode = ['saison' => $d['saison'], 'debut' => '', 'fin' => ''];
        unset($this->saisons);
        session()->now('succes', 'Période ajoutée.');
    }

    public function changerAnnee(int $pas): void
    {
        $this->annee = max(2000, min(2100, $this->annee + $pas));
    }

    /** Clic sur un jour du calendrier : 1er clic = début de la période, 2e clic = fin. */
    public function choisirJour(string $jour): void
    {
        $this->gerer();
        abort_unless($this->dateValide($jour), 404);
        $p = &$this->nouvellePeriode;
        if ($p['debut'] === '' || $p['fin'] !== '' || $jour < $p['debut']) {
            [$p['debut'], $p['fin']] = [$jour, ''];
        } else {
            $p['fin'] = $jour;
        }
        $this->resetValidation();
    }

    public function supprimerPeriode(int $id): void
    {
        $this->gerer();
        DB::table('tarif_periodes')->where('id', $id)->delete();
        unset($this->saisons);
    }

    /** Copie les périodes d'une année sur l'année suivante (mêmes jours), sans doubler celles déjà là. */
    public function copierAnnee(int $annee): void
    {
        $this->gerer();
        $n = 0;
        foreach (DB::table('tarif_periodes')->whereYear('date_debut', $annee)->get() as $p) {
            $debut = Carbon::parse($p->date_debut)->addYear()->toDateString();
            $fin = Carbon::parse($p->date_fin)->addYear()->toDateString();
            if (! DB::table('tarif_periodes')->where('id_saison', $p->id_saison)->where('date_debut', $debut)->where('date_fin', $fin)->exists()) {
                DB::table('tarif_periodes')->insert(['id_saison' => $p->id_saison, 'date_debut' => $debut, 'date_fin' => $fin]);
                $n++;
            }
        }
        unset($this->saisons);
        session()->now('succes', $n ? "$n période".($n > 1 ? 's copiées' : ' copiée').' sur '.($annee + 1).'.' : 'Rien à copier : les périodes de '.($annee + 1).' sont déjà là.');
    }

    // ─────────────── Prix ───────────────

    public function ouvrirLigne(int $id = 0): void
    {
        $this->gerer();
        $this->resetValidation();
        $this->ligneEditee = $id;
        if ($id === 0) {
            $this->ligne = ['formule' => (string) array_key_first($this->formules), 'salles' => [], 'prix' => '', 'options' => [], 'note' => ''];

            return;
        }
        $l = DB::table('tarif_lignes')->findOrFail($id);
        $this->ligne = [
            'formule' => (string) $l->id_formule,
            'salles' => DB::table('tarif_ligne_salle')->where('id_ligne', $id)->pluck('id_salle')->map(fn ($s) => (string) $s)->all(),
            'prix' => (string) (float) $l->prix,
            // options par position dans config('queenpark.options_salle') : un nom avec « / » ou des espaces ne fait pas un bon nom de champ
            'options' => collect(config('queenpark.options_salle'))->map(fn ($o) => isset(GrilleTarifaire::options($l->options)[$o]) ? (string) GrilleTarifaire::options($l->options)[$o] : '')->all(),
            'note' => (string) $l->note,
        ];
    }

    public function fermerLigne(): void
    {
        $this->ligneEditee = null;
        $this->resetValidation();
    }

    public function enregistrerLigne(): void
    {
        $this->gerer();
        abort_if($this->ligneEditee === null || ! $this->saisonPrix, 404);
        $options = config('queenpark.options_salle');
        $this->validate([
            'ligne.formule' => ['required', Rule::exists('tarif_formules', 'id')],
            'ligne.salles' => ['required', 'array', 'min:1'], 'ligne.salles.*' => [Rule::exists('salles', 'id')],
            'ligne.prix' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'ligne.options' => ['array'], 'ligne.options.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'ligne.note' => ['nullable', 'string', 'max:255'],
        ], ['ligne.salles.required' => 'Cochez au moins une salle.'], ['ligne.formule' => 'formule', 'ligne.prix' => 'prix', 'ligne.options.*' => 'supplément']);

        // Une salle n'a qu'un prix par formule et par saison
        $deja = DB::table('tarif_lignes as l')->join('tarif_ligne_salle as ls', 'ls.id_ligne', '=', 'l.id')->join('salles as s', 's.id', '=', 'ls.id_salle')
            ->where('l.id_saison', $this->saisonPrix)->where('l.id_formule', (int) $this->ligne['formule'])->where('l.id', '!=', $this->ligneEditee)
            ->whereIn('ls.id_salle', array_map('intval', $this->ligne['salles']))->pluck('s.nom');
        if ($deja->isNotEmpty()) {
            throw ValidationException::withMessages(['ligne.salles' => $deja->join(', ').' : déjà un prix pour cette formule dans cette saison (modifiez la ligne existante).']);
        }

        $supplements = collect($options)->mapWithKeys(fn ($o, $i) => [$o => $this->ligne['options'][$i] ?? null])
            ->filter(fn ($v) => $v !== '' && $v !== null)->map(fn ($v) => (float) $v)->all();
        $valeurs = ['id_saison' => $this->saisonPrix, 'id_formule' => (int) $this->ligne['formule'], 'prix' => (float) $this->ligne['prix'],
            'options' => $supplements ? json_encode($supplements, JSON_UNESCAPED_UNICODE) : null, 'note' => trim($this->ligne['note']) ?: null, 'updated_at' => now()];
        DB::transaction(function () use ($valeurs) {
            $id = $this->ligneEditee ?: DB::table('tarif_lignes')->insertGetId($valeurs + ['created_at' => now()]);
            if ($this->ligneEditee) {
                DB::table('tarif_lignes')->where('id', $id)->update($valeurs);
                DB::table('tarif_ligne_salle')->where('id_ligne', $id)->delete();
            }
            DB::table('tarif_ligne_salle')->insert(array_map(fn ($s) => ['id_ligne' => $id, 'id_salle' => (int) $s], array_unique($this->ligne['salles'])));
        });
        $this->ligneEditee = null;
        session()->now('succes', 'Prix enregistré.');
    }

    public function supprimerLigne(int $id): void
    {
        $this->gerer();
        DB::table('tarif_lignes')->where('id', $id)->delete();
        session()->now('succes', 'Ligne supprimée.');
    }

    /** Copie toutes les lignes d'une autre saison dans la saison affichée (si elle n'a encore aucun prix). */
    public function copierPrix(): void
    {
        $this->gerer();
        $source = (int) $this->copierDepuis;
        abort_if(! $this->saisonPrix || ! $source || $source === $this->saisonPrix, 404);
        if (DB::table('tarif_lignes')->where('id_saison', $this->saisonPrix)->exists()) {
            session()->now('erreur', 'Cette saison a déjà des prix : la copie ne se fait que dans une saison vide.');

            return;
        }
        DB::transaction(function () use ($source) {
            foreach (DB::table('tarif_lignes')->where('id_saison', $source)->get() as $l) {
                $id = DB::table('tarif_lignes')->insertGetId(['id_saison' => $this->saisonPrix, 'id_formule' => $l->id_formule, 'prix' => $l->prix,
                    'options' => $l->options, 'note' => $l->note, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('tarif_ligne_salle')->insert(DB::table('tarif_ligne_salle')->where('id_ligne', $l->id)->get()
                    ->map(fn ($s) => ['id_ligne' => $id, 'id_salle' => $s->id_salle])->all());
            }
        });
        $this->copierDepuis = '';
        session()->now('succes', 'Prix copiés : ajustez-les.');
    }

    public function render(GrilleTarifaire $grille)
    {
        $lignes = collect();
        if ($this->onglet === 'prix' && $this->saisonPrix) {
            $salles = DB::table('tarif_ligne_salle as ls')->join('salles as s', 's.id', '=', 'ls.id_salle')->get(['ls.id_ligne', 's.nom'])->groupBy('id_ligne');
            $lignes = DB::table('tarif_lignes as l')->join('tarif_formules as f', 'f.id', '=', 'l.id_formule')->where('l.id_saison', $this->saisonPrix)
                ->orderBy('f.heure_debut')->orderBy('f.heure_fin')->orderBy('l.id')->get(['l.*', 'f.nom as formule', 'f.heure_debut', 'f.heure_fin'])
                ->each(function ($l) use ($salles) {
                    $l->salles = $salles->get($l->id, collect())->pluck('nom')->all();
                    $l->options = GrilleTarifaire::options($l->options);
                });
        }

        return view('livewire.tarifs.grille', [
            'consultation' => $this->onglet === 'consulter' ? $grille->grille($this->date) : null,
            'calendrier' => $this->onglet === 'saisons' ? $grille->calendrier($this->annee) : [],
            'listeFormules' => $grille->formules(),
            'etapesFormules' => $this->onglet === 'formules' ? $grille->etapes() : collect(),
            'lignes' => $lignes,
            'optionsSalle' => config('queenpark.options_salle'),
            'peutGerer' => Gate::allows('grille_tarifaire'),
            'annees' => DB::table('tarif_periodes')->selectRaw('DISTINCT YEAR(date_debut) a')->orderBy('a')->pluck('a')->map(fn ($a) => (int) $a)->all(),
        ]);
    }
}
