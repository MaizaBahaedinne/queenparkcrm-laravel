<?php

namespace App\Services\Crm;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Prospect;
use App\Models\Salle;
use App\Models\TarifMusiciens;
use App\Services\Tarifs\GrilleTarifaire;
use App\Services\Vitrine\SiteVitrine;
use App\Support\Format;
use Illuminate\Support\Carbon;

/**
 * 🎯 Estimation détaillée des coûts d'une demande client (fiche prospect).
 * Les prix viennent des tarifs : grille tarifaire des salles (saison × formule + options), troupe selon le nombre
 * de musiciens et chanteurs, artistes, packs photo. La limousine et les lignes libres sont saisies à la main ; une remise peut s'ajouter.
 */
class EstimationCouts
{
    public function __construct(private readonly GrilleTarifaire $grille) {}

    /** @return array{salle: string, date: string, formules: list<string>, options: list<string>, musiciens: string, chanteurs: list<string>, artistes: list<string>, pack: string, limousine: string, remise: string, lignes: list<array{libelle: string, montant: string}>} */
    public static function vide(): array
    {
        return ['salle' => '', 'date' => '', 'formules' => [], 'options' => [], 'musiciens' => '', 'chanteurs' => [], 'artistes' => [], 'pack' => '',
            'limousine' => '', 'remise' => '', 'lignes' => []];
    }

    /** Premier jet d'après la demande : salle, date, et les réponses du simulateur du site quand il y en a (notes). */
    public function initiale(Prospect $p): array
    {
        $e = self::vide();
        $notes = (string) $p->notes;
        $e['salle'] = $p->id_salle ? (string) $p->id_salle : '';
        $e['date'] = $p->date_souhaitee?->toDateString() ?? '';

        $formules = $this->grille->formules();
        if (preg_match('/^Moments : (.+)$/mu', $notes, $m)) {
            $e['formules'] = $formules->filter(fn ($f) => mb_stripos($m[1], (string) $f->nom) !== false)->map(fn ($f) => (string) $f->id)->values()->all();
        }
        if ($e['formules'] === [] && $formules->isNotEmpty()) {
            $e['formules'] = [(string) $formules->last()->id]; // la dernière de la journée (la soirée, d'habitude)
        }
        if (preg_match('/^Troupe musicale : oui/mu', $notes) || preg_match('/^Services : .*troupe/miu', $notes)) {
            $e['musiciens'] = (string) (TarifMusiciens::orderBy('nombre')->value('nombre') ?? '');
        }
        if (preg_match('/^Artistes souhaités : (.+)$/mu', $notes, $m)) {
            $noms = array_map('trim', explode(',', $m[1]));
            $e['artistes'] = Artiste::whereIn(Artiste::COLONNE_NOM, $noms)->pluck('id')->map(fn ($id) => (string) $id)->all();
        }
        if (preg_match('/^Photographe : oui(?: \((.+)\))?/mu', $notes, $m)) {
            $pack = isset($m[1]) ? PackPhoto::where(PackPhoto::COLONNE_NOM, trim($m[1]))->value('id') : null;
            $e['pack'] = (string) ($pack ?? PackPhoto::tries()->value('id') ?? '');
        }
        if (preg_match('/^Limousine : oui/mu', $notes)) {
            $e['limousine'] = '0';
        }

        return $e;
    }

    /** Remet une estimation enregistrée (ou envoyée par le formulaire) dans la forme attendue. */
    public static function normaliser(?array $e): array
    {
        $e = array_replace(self::vide(), array_intersect_key($e ?? [], self::vide()));
        foreach (['formules', 'options', 'chanteurs', 'artistes'] as $liste) {
            $e[$liste] = array_values(array_map('strval', array_filter((array) $e[$liste], fn ($v) => $v !== '' && $v !== null)));
        }
        $e['lignes'] = array_values(array_map(fn ($l) => ['libelle' => (string) ($l['libelle'] ?? ''), 'montant' => (string) ($l['montant'] ?? '')], (array) $e['lignes']));
        foreach (['salle', 'date', 'musiciens', 'pack', 'limousine', 'remise'] as $champ) {
            $e[$champ] = (string) $e[$champ];
        }

        return $e;
    }

    /**
     * Le détail chiffré.
     *
     * @return array{saison: ?object, lignes: list<array{groupe: string, libelle: string, detail: string, montant: ?float}>, total: float, manquants: int}
     */
    public function calculer(array $e): array
    {
        $e = self::normaliser($e);
        $lignes = [];
        $date = $this->dateValide($e['date']) ? $e['date'] : null;
        $salle = ctype_digit($e['salle']) ? Salle::find((int) $e['salle']) : null;
        $saison = $date ? $this->grille->saison($date) : null;

        // Salle : une ligne par formule (prix de la saison + options)
        $formules = $this->grille->formules()->keyBy('id');
        foreach ($e['formules'] as $id) {
            $f = $formules[(int) $id] ?? null;
            if (! $f) {
                continue;
            }
            $libelle = ($salle?->nom ?? 'Salle').' · '.$f->nom.' ('.Format::heure($f->heure_debut).' → '.Format::heure($f->heure_fin).')';
            $prix = $salle && $date ? $this->grille->prix($salle->id, $date, (int) $f->id, $e['options']) : null;
            if (! $prix) {
                $raison = match (true) {
                    ! $salle => 'choisissez la salle',
                    ! $date => 'choisissez la date',
                    ! $saison => 'cette date n\'est dans aucune saison',
                    default => 'pas de prix dans la grille pour cette salle',
                };
                $lignes[] = ['groupe' => 'salle', 'libelle' => $libelle, 'detail' => 'Prix à fixer : '.$raison, 'montant' => null];

                continue;
            }
            $lignes[] = ['groupe' => 'salle', 'libelle' => $libelle, 'detail' => $prix['saison']->nom.($prix['note'] ? ' · '.$prix['note'] : ''), 'montant' => $prix['prix']];
            foreach ($prix['options'] as $option => $supplement) {
                $lignes[] = ['groupe' => 'salle', 'libelle' => '+ '.$option, 'detail' => $f->nom, 'montant' => $supplement];
            }
            foreach ($prix['sans_prix'] as $option) {
                $lignes[] = ['groupe' => 'salle', 'libelle' => '+ '.$option, 'detail' => 'Option sans supplément dans la grille', 'montant' => 0.0];
            }
        }

        if (ctype_digit($e['musiciens']) && (int) $e['musiciens'] > 0) {
            $tarif = TarifMusiciens::where('nombre', (int) $e['musiciens'])->value('prix');
            $lignes[] = ['groupe' => 'animation', 'libelle' => 'Troupe · '.$e['musiciens'].' musiciens', 'detail' => $tarif === null ? 'Pas de tarif pour ce nombre' : '', 'montant' => $tarif === null ? null : (float) $tarif];
            // Chanteurs de la troupe : leur prix s'ajoute à celui des musiciens (comme sur le contrat de la troupe)
            if ($e['chanteurs']) {
                foreach (Chanteur::whereIn('id', array_map('intval', $e['chanteurs']))->tries()->get() as $c) {
                    $lignes[] = ['groupe' => 'animation', 'libelle' => 'Chanteur · '.SiteVitrine::nomPropre($c->nom), 'detail' => 'Avec la troupe', 'montant' => (float) $c->prix];
                }
            }
        }
        if ($e['artistes']) {
            foreach (Artiste::whereIn('id', array_map('intval', $e['artistes']))->tries()->get() as $a) {
                $lignes[] = ['groupe' => 'animation', 'libelle' => $a->nom, 'detail' => Artiste::TYPES[$a->type] ?? 'Artiste', 'montant' => (float) $a->prix];
            }
        }
        if (ctype_digit($e['pack']) && ($pack = PackPhoto::find((int) $e['pack']))) {
            $lignes[] = ['groupe' => 'services', 'libelle' => 'Photographe · '.$pack->nom, 'detail' => '', 'montant' => (float) $pack->prix];
        }
        if ($e['limousine'] !== '') {
            $montant = is_numeric($e['limousine']) && (float) $e['limousine'] > 0 ? (float) $e['limousine'] : null;
            $lignes[] = ['groupe' => 'services', 'libelle' => 'Limousine', 'detail' => $montant === null ? 'Prix à fixer selon le trajet' : '', 'montant' => $montant];
        }
        foreach ($e['lignes'] as $l) {
            if (trim($l['libelle']) !== '' || is_numeric($l['montant'])) {
                $lignes[] = ['groupe' => 'autres', 'libelle' => trim($l['libelle']) ?: 'Autre', 'detail' => '', 'montant' => is_numeric($l['montant']) ? (float) $l['montant'] : null];
            }
        }
        if (is_numeric($e['remise']) && (float) $e['remise'] > 0) {
            $lignes[] = ['groupe' => 'remise', 'libelle' => 'Remise', 'detail' => '', 'montant' => -(float) $e['remise']];
        }

        return [
            'saison' => $saison,
            'lignes' => $lignes,
            'total' => round(array_sum(array_map(fn ($l) => $l['montant'] ?? 0, $lignes)), 3),
            'manquants' => count(array_filter($lignes, fn ($l) => $l['montant'] === null)),
        ];
    }

    /** Le détail en texte, à copier dans WhatsApp ou un e-mail. */
    public function texte(Prospect $p, array $calcul, array $e): string
    {
        $e = self::normaliser($e);
        $entete = 'Estimation Queen Park · '.$p->nomComplet()
            .($this->dateValide($e['date']) ? ' · '.Format::date(Carbon::parse($e['date']), 'd/m/Y') : '');

        return collect([$entete, ''])
            ->merge(collect($calcul['lignes'])->map(fn ($l) => '• '.$l['libelle'].' : '.($l['montant'] === null ? 'à préciser' : Format::montant($l['montant']))))
            ->push('', 'Total estimé : '.Format::montant($calcul['total']).($calcul['manquants'] ? ' (hors éléments à préciser)' : ''))
            ->join("\n");
    }

    private function dateValide(string $d): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
