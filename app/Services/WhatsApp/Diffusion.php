<?php

namespace App\Services\WhatsApp;

use App\Support\Telephone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 📣 SMS groupé : un même message pour les clients des contrats de salle des années choisies
 * (pré-réservations en option). Un seul SMS par numéro (le contrat le plus proche donne {maries}, {date}, {salle}).
 * Rien ne part avant « Envoyer » : les SMS rejoignent alors la file (et partent seuls si le canal SMS est allumé).
 */
class Diffusion
{
    public const VARIABLES = [
        'maries' => ['Noms des mariés', 'Sarra & Amine'],
        'date' => ['Date de la fête', '19/06/2027'],
        'salle' => ['Salle', 'Ambassadeur'],
    ];

    /** Années des fêtes à venir (cette année comprise) → nombre de contrats de salle. */
    public static function annees(bool $avecPre = false): array
    {
        return self::requete([], $avecPre)->whereYear('r.date_reservation', '>=', now()->year)
            ->selectRaw('YEAR(r.date_reservation) AS annee, COUNT(*) AS n')->groupBy('annee')->orderBy('annee')
            ->pluck('n', 'annee')->map(fn ($n) => (int) $n)->all();
    }

    private static function requete(array $annees, bool $avecPre)
    {
        return DB::table('reservations as r')->where('r.type_service', 'salle')->whereNull('r.id_contrat_salle')
            ->whereRaw("COALESCE(r.statut, '') NOT LIKE 'annul%'")
            ->when(! $avecPre, fn ($q) => $q->whereRaw("COALESCE(r.type_contrat, '') <> 'pre_contrat'"))
            ->when($avecPre, fn ($q) => $q->where(fn ($w) => $w->whereNull('r.date_limite')->orWhereRaw("COALESCE(r.type_contrat, '') <> 'pre_contrat'")
                ->orWhere('r.date_limite', '>=', today()->toDateString())))
            ->when($annees, fn ($q) => $q->where(fn ($w) => collect($annees)->each(fn ($a) => $w->orWhereYear('r.date_reservation', (int) $a))));
    }

    /**
     * Un destinataire par numéro de téléphone (le contrat le plus proche).
     *
     * @param  list<int|string>  $annees
     * @return Collection<string, object> numéro (216XXXXXXXX, ou « sans:id ») → contrat
     */
    public static function destinataires(array $annees, bool $avecPre = false): Collection
    {
        if ($annees === []) {
            return collect();
        }
        $liste = [];
        self::requete($annees, $avecPre)->leftJoin('salles as s', 's.id', '=', 'r.service_id')
            ->orderBy('r.date_reservation')->orderBy('r.id')
            ->get(['r.id', 'r.telephone', 'r.nom_client', 'r.prenom_client', 'r.noms_maries', 'r.date_reservation', 's.nom as salle'])
            ->each(function ($r) use (&$liste) {
                $tel = Telephone::whatsappAncien($r->telephone);
                $cle = $tel ?? 'sans:'.$r->id;
                $liste[$cle] ??= $r;
            });

        return collect($liste);
    }

    /** Le message d'un client, variables remplies, sans émojis si le canal SMS le demande. */
    public static function texte(string $modele, object $r): string
    {
        $maries = trim((string) $r->noms_maries) ?: trim($r->prenom_client.' '.$r->nom_client);
        $texte = strtr($modele, [
            '{maries}' => $maries,
            '{date}' => $r->date_reservation ? Carbon::parse($r->date_reservation)->format('d/m/Y') : '',
            '{salle}' => (string) $r->salle,
        ]);

        return Sms::texte($texte, (bool) (Sms::reglages()['sans_emoji'] ?? true));
    }

    /**
     * Met le message dans la file SMS pour chaque destinataire. Retour : [id de la diffusion, SMS mis en file, numéros manquants].
     *
     * @param  list<int|string>  $annees
     */
    public function envoyer(string $modele, array $annees, bool $avecPre, string $par): array
    {
        $destinataires = self::destinataires($annees, $avecPre);
        $parts = $destinataires->map(fn ($r) => Sms::parts(self::texte($modele, $r)))->max() ?? 1;

        return DB::transaction(function () use ($modele, $annees, $avecPre, $par, $destinataires, $parts) {
            $id = DB::table('sms_diffusions')->insertGetId([
                'message' => $modele,
                'cible' => mb_substr('Contrats de salle '.implode(', ', $annees).($avecPre ? ' (avec pré-réservations)' : ''), 0, 255),
                'destinataires' => $destinataires->count(), 'sms_par_client' => $parts, 'cree_par' => mb_substr($par, 0, 100), 'cree_le' => now(),
            ]);
            $enFile = 0;
            $manquants = 0;
            foreach ($destinataires as $tel => $r) {
                $sansNumero = str_starts_with($tel, 'sans:');
                DB::table('sms_messages')->insertOrIgnore([
                    'cle' => "diffusion:$id:$tel", 'type' => 'diffusion', 'id_reservation' => $r->id,
                    'destinataire' => mb_substr(trim((string) $r->noms_maries) ?: trim($r->prenom_client.' '.$r->nom_client), 0, 255),
                    'source' => "client:{$r->id}", 'telephone' => $sansNumero ? null : $tel, 'telephone_brut' => mb_substr((string) $r->telephone, 0, 100),
                    'message' => self::texte($modele, $r), 'statut' => $sansNumero ? 'numero_invalide' : 'en_attente',
                ]);
                $sansNumero ? $manquants++ : $enFile++;
            }

            return [$id, $enFile, $manquants];
        });
    }

    /** Les envois passés, avec où en sont leurs SMS. */
    public static function historique(): Collection
    {
        $etats = DB::table('sms_messages')->where('type', 'diffusion')
            ->selectRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(cle, ':', 2), ':', -1) AS id_diffusion, statut, COUNT(*) AS n")
            ->groupBy('id_diffusion', 'statut')->get()->groupBy('id_diffusion');

        return DB::table('sms_diffusions')->orderByDesc('id')->limit(20)->get()->map(function ($d) use ($etats) {
            $e = ($etats[(string) $d->id] ?? collect())->pluck('n', 'statut');
            $d->envoyes = (int) ($e['envoye'] ?? 0);
            $d->attente = (int) ($e['en_attente'] ?? 0) + (int) ($e['erreur'] ?? 0);
            $d->manquants = (int) ($e['numero_invalide'] ?? 0);

            return $d;
        });
    }
}
