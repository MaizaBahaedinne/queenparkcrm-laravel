<?php

namespace App\Services\WhatsApp;

use App\Support\Telephone;
use Illuminate\Support\Facades\DB;

/**
 * Vœux des fêtes (Ramadan, Aïd, Mouled, jours de l'an), comme l'ancien config/fetes.php.
 * Le jour de la fête (à partir de 8 h), un message est préparé pour chaque client (un seul par numéro).
 * Les fêtes lunaires peuvent changer d'un jour : leur date se corrige dans WhatsApp > Fêtes.
 */
class Fetes
{
    /** code => [nom, icône, mois, jour, calendrier hégirien ?] */
    public const LISTE = [
        'fete_ramadan' => ['Ramadan', '🌙', 9, 1, true],
        'fete_aid_fitr' => ['Aïd el-Fitr (Aïd Esghir)', '🎉', 10, 1, true],
        'fete_aid_adha' => ['Aïd el-Adha (Aïd El Kebir)', '🐑', 12, 10, true],
        'fete_an_hegirien' => ['Nouvel an hégirien', '🕌', 1, 1, true],
        'fete_mouled' => ['Mouled', '🕯️', 3, 12, true],
        'fete_an_nouveau' => ['Nouvel an (1er janvier)', '🎆', 1, 1, false],
    ];

    /** Après ce délai, un vœu pas encore envoyé n'a plus de sens. */
    public const JOURS_ENVOI = 3;

    public function __construct(private FileMessages $file) {}

    /** Date hégirienne → grégorienne (calendrier arithmétique, à un jour près). */
    public static function hegireVersDate(int $a, int $m, int $j): string
    {
        $jd = intdiv(11 * $a + 3, 30) + 354 * $a + 30 * $m - intdiv($m - 1, 2) + $j + 1948440 - 385;

        return gmdate('Y-m-d', ($jd - 2440588) * 86400);
    }

    /** Prochaine date calculée de la fête (aujourd'hui compris). */
    public static function dateCalculee(string $code, string $aujourdhui): string
    {
        [, , $mois, $jour, $hegire] = self::LISTE[$code];
        $an = (int) substr($aujourdhui, 0, 4);
        $a = $hegire ? (int) floor(($an - 622) * 1.0307) - 1 : $an;
        do {
            $d = $hegire ? self::hegireVersDate($a, $mois, $jour) : sprintf('%04d-%02d-%02d', $a, $mois, $jour);
            $a++;
        } while ($d < $aujourdhui);

        return $d;
    }

    /** Date de la fête : celle corrigée par Queen Park si elle est encore d'actualité, sinon la date calculée. */
    public static function date(string $code): string
    {
        $corrigee = (string) Parametres::lire("date_$code", '');

        return $corrigee !== '' && $corrigee >= today()->subDays(7)->toDateString() ? $corrigee : self::dateCalculee($code, today()->toDateString());
    }

    /** Clients à qui envoyer les vœux : [numéro => réservation], un seul message par numéro. */
    public static function clients(): array
    {
        $tous = Parametres::lire('fetes_clients', 'avenir') === 'tous';
        $liste = [];
        DB::table('reservations')->where('type_contrat', 'contrat')->whereNull('id_contrat_salle')->whereRaw("COALESCE(statut, '') NOT LIKE 'annul%'")
            ->when(! $tous, fn ($q) => $q->where('date_reservation', '>=', today()->toDateString()))
            ->orderByDesc('date_reservation')->orderByDesc('id')
            ->get(['id', 'nom_client', 'prenom_client', 'noms_maries', 'telephone', 'whatsapp'])
            ->each(function ($r) use (&$liste) {
                $tel = Telephone::whatsappAncien(trim((string) $r->whatsapp) !== '' ? $r->whatsapp : $r->telephone);
                if ($tel !== null && ! isset($liste[$tel])) {
                    $liste[$tel] = $r;
                }
            });

        return $liste;
    }

    /** Prépare les vœux d'une fête. Un numéro qui les a déjà reçus depuis 60 jours est sauté. */
    public function preparer(string $code): int
    {
        $deja = DB::table('whatsapp_messages')->where('type', $code)->where('date_creation', '>=', now()->subDays(60))->pluck('telephone')->flip();
        $n = 0;
        foreach (self::clients() as $tel => $r) {
            if (isset($deja[$tel])) {
                continue;
            }
            $nom = Notifications::nomClient($r);
            $msg = $this->file->texte($code, ['client' => $nom, 'maries' => $r->noms_maries ?: $nom]);
            if ($msg === null) {
                return 0; // message désactivé
            }
            if ($this->file->enfiler("$code:".today()->toDateString().":$tel", $code, null, $nom, "client:{$r->id}", '+'.$tel, $msg)) {
                $n++;
            }
        }

        return $n;
    }

    /** Prépare les vœux du jour et retire ceux qui n'ont pas été envoyés à temps. */
    public function synchroniser(): int
    {
        DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->where('type', 'like', 'fete\_%')
            ->where('date_creation', '<', now()->subDays(self::JOURS_ENVOI))->update(['statut' => 'ignore', 'date_envoi' => now()]);
        if (now()->hour < 8) {
            return 0;
        }
        $n = 0;
        $api = CloudApi::config() !== null;
        foreach (self::LISTE as $code => $fete) {
            // Envoi automatique : une fête lunaire attend le bouton « Préparer », pour ne pas partir un jour trop tôt
            if ($fete[4] && $api) {
                continue;
            }
            $date = self::date($code);
            if ($date !== today()->toDateString() || Parametres::lire("prepare_$code") === $date) {
                continue;
            }
            $n += $this->preparer($code);
            Parametres::ecrire("prepare_$code", $date);
        }

        return $n;
    }
}
