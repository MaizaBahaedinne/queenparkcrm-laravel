<?php

namespace App\Models;

use App\Http\Middleware\DemoEspaceClient;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Carte d'invitation en ligne d'un contrat de salle (table invitations) : un lien public secret (jeton)
 * que le couple partage. Date, heures, salle, dîner et programme viennent du contrat et de « Préparer mon mariage ».
 */
class Invitation extends Model
{
    public $timestamps = true;

    protected $table = 'invitations';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['prenom_1', 'prenom_2'];

    private const JOURS_AR = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    private const MOIS_AR = [1 => 'جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'vues' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'id_reservation');
    }

    public static function nouveauJeton(): string
    {
        return Str::random(32);
    }

    /** La carte du contrat, créée avec les prénoms tirés de « Sami & Rim ». */
    public static function pourContrat(Reservation $c): self
    {
        $existante = self::firstWhere('id_reservation', $c->id);
        if ($existante) {
            return $existante;
        }
        $noms = preg_split('/\s*(?:&|\bet\b|\+|\/)\s*/u', trim(html_entity_decode((string) $c->noms_maries, ENT_QUOTES, 'UTF-8')), 2) ?: [];

        $champs = ['id_reservation' => $c->id, 'jeton' => self::nouveauJeton(), 'actif' => true,
            'prenom_1' => Str::limit(trim($noms[0] ?? '') ?: (string) $c->prenom_client, 60, ''), 'prenom_2' => Str::limit(trim($noms[1] ?? ''), 60, '')];

        // démo de l'espace client (écran de la remise du contrat, en lecture seule) : la carte est montrée sans être créée ;
        // elle le sera à la première visite du client
        return DemoEspaceClient::actif() ? (new self)->forceFill($champs + ['vues' => 0]) : self::create($champs);
    }

    public function lien(?string $invite = null): string
    {
        $invite = trim((string) $invite);

        return route('invitation', $this->jeton).($invite !== '' ? '?invite='.rawurlencode(Str::limit($invite, 60, '')) : '');
    }

    public function initiales(): string
    {
        return mb_strtoupper(mb_substr($this->prenom_1, 0, 1)).($this->prenom_2 !== '' ? '&'.mb_strtoupper(mb_substr($this->prenom_2, 0, 1)) : '');
    }

    /** Ce qu'affiche la carte, à partir du contrat (et de la préparation du mariage s'il y en a une). */
    public function carte(): array
    {
        $c = $this->reservation;
        $debut = Carbon::parse($c->date_reservation->toDateString().' '.(substr((string) $c->heure_debut, 0, 5) ?: '20:00'));
        $fin = $c->heure_fin ? Carbon::parse($c->date_reservation->toDateString().' '.substr((string) $c->heure_fin, 0, 5)) : $debut->copy()->addHours(5);
        if ($fin->lte($debut)) {
            $fin->addDay();
        }
        $diner = (bool) preg_match('/cuisine|table/i', (string) $c->options_choisies);
        $prep = (array) (PreparationMariage::firstWhere('id_reservation', $c->id)?->donnees ?? []);
        $h = fn (?string $saisie, int $minutes) => preg_match('/^\d{2}:\d{2}$/', (string) $saisie) ? $saisie : $debut->copy()->addMinutes($minutes)->format('H:i');

        $programme = array_values(array_filter([
            [$debut->format('H:i'), 'Accueil des invités', 'استقبال الضيوف'],
            [$h($prep['entree'] ?? $prep['arrivee_maries'] ?? null, 45), 'Entrée des mariés', 'دخول العروسين'],
            $diner ? [$debut->copy()->addMinutes(90)->format('H:i'), 'Dîner', 'العشاء'] : null,
            [$h($prep['gateau'] ?? null, 150), 'Gâteau & photos', 'قطع الحلوى والصور'],
            [$debut->copy()->addMinutes(180)->format('H:i'), 'Soirée dansante', 'السهرة'],
            [$fin->format('H:i'), 'Fin de la fête', 'نهاية الحفل'],
        ]));
        usort($programme, fn ($a, $b) => strcmp($this->ordre($a[0], $debut), $this->ordre($b[0], $debut)));

        return [
            'debut' => $debut, 'fin' => $fin, 'diner' => $diner ? $debut->copy()->addMinutes(90)->format('H\hi') : null,
            'jour_semaine' => ucfirst($debut->locale('fr')->isoFormat('dddd')), 'jour' => $debut->format('j'),
            'mois_annee' => ucfirst($debut->locale('fr')->isoFormat('MMMM YYYY')),
            'date_ar' => self::JOURS_AR[$debut->dayOfWeek].' '.$debut->format('j').' '.self::MOIS_AR[$debut->month].' '.$debut->year,
            'salle' => $c->salle?->nom, 'programme' => $programme,
        ];
    }

    /** Les heures après minuit passent après celles de la soirée. */
    private function ordre(string $heure, Carbon $debut): string
    {
        return ($heure < $debut->format('H:i') ? '1' : '0').$heure;
    }

    /** La carte n'est plus visible une semaine après la fête, ni si le contrat est annulé ou l'espace fermé. */
    public function visible(): bool
    {
        $c = $this->reservation;

        return $this->actif && $c && ! $c->estAnnulee() && ! $c->espace_client_ferme && $c->date_reservation->gte(today()->subDays(7));
    }
}
