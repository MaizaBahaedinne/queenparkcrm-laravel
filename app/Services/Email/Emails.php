<?php

namespace App\Services\Email;

use App\Exceptions\RegleMetier;
use App\Mail\MessageLibre;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Crm\ProspectsService;
use App\Services\WhatsApp\Reglages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * ✉️ E-mails écrits à la main à un client ou un prospect (page Communication → E-mails).
 *
 *  - Envoi par la boîte mail du domaine (OVH MX Plan : ssl0.ovh.net, port 465 SSL), réglée sur la page
 *    « Connexion e-mail ». Les réglages (dont le mot de passe) sont chiffrés sur le disque « reglages ».
 *  - Chaque envoi, réussi ou non, est noté dans emails_envoyes ; un e-mail à un prospect est aussi noté dans ses échanges.
 */
class Emails
{
    public const MAILER = 'queenpark_email';

    /** Réglages OVH MX Plan (l'identifiant est l'adresse e-mail complète). */
    public const OVH = ['hote' => 'ssl0.ovh.net', 'port' => 465];

    public static function reglages(): array
    {
        return Reglages::lire('email', [
            'hote' => self::OVH['hote'], 'port' => self::OVH['port'], 'adresse' => '', 'mot_de_passe' => '',
            'nom' => 'Queen Park', 'signature' => "L'équipe Queen Park",
        ]);
    }

    public static function enregistrer(array $c): bool
    {
        return Reglages::ecrire('email', $c);
    }

    /** Serveur, adresse et mot de passe présents : on peut envoyer. */
    public static function pret(array $c): bool
    {
        return $c['hote'] !== '' && $c['adresse'] !== '' && $c['mot_de_passe'] !== '';
    }

    /**
     * Envoie un e-mail et le note dans l'historique.
     *
     * @throws RegleMetier adresse invalide, boîte mail pas réglée, ou envoi refusé
     */
    public function envoyer(string $destinataire, ?string $nom, string $sujet, string $message, Utilisateur $par, ?Reservation $contrat = null, ?Prospect $prospect = null): void
    {
        $destinataire = mb_strtolower(trim($destinataire));
        $sujet = trim($sujet);
        $message = trim($message);
        $v = Validator::make(compact('destinataire', 'sujet', 'message'), [
            'destinataire' => ['required', 'email', 'max:150'],
            'sujet' => ['required', 'max:200'],
            'message' => ['required', 'max:20000'],
        ], [], ['destinataire' => 'adresse e-mail', 'sujet' => 'sujet', 'message' => 'message']);
        if ($v->fails()) {
            $champ = array_key_first($v->errors()->messages());
            throw new RegleMetier($v->errors()->first($champ), $champ);
        }
        $c = self::reglages();
        if (! self::pret($c)) {
            throw new RegleMetier('Réglez d\'abord la boîte mail d\'envoi (Administration → Connexion e-mail).');
        }

        $erreur = null;
        try {
            $this->mailer($c)->to($destinataire, $nom ?: null)->send(new MessageLibre($sujet, $message, $c));
        } catch (Throwable $e) {
            report($e);
            $erreur = self::expliquer($e->getMessage());
        }

        DB::table('emails_envoyes')->insert([
            'destinataire' => $destinataire, 'nom' => $nom ? mb_substr($nom, 0, 150) : null,
            'id_reservation' => $contrat?->id, 'id_prospect' => $prospect?->id,
            'sujet' => mb_substr($sujet, 0, 200), 'message' => $message, 'statut' => $erreur ? 'erreur' : 'envoye',
            'erreur' => $erreur, 'envoye_par' => mb_substr($par->nom ?: $par->email, 0, 100), 'created_at' => now(),
        ]);
        if ($erreur) {
            throw new RegleMetier($erreur);
        }
        if ($prospect) {
            app(ProspectsService::class)->noterEmail($prospect, $sujet, $par);
        }
    }

    /** Un e-mail de test vers l'adresse donnée (page Connexion e-mail). */
    public function tester(array $c, string $a): void
    {
        $this->mailer($c)->to($a)->send(new MessageLibre('Queen Park : e-mail de test',
            "Bonjour,\n\nCet e-mail de test confirme que la boîte d'envoi de Queen Park fonctionne.", $c));
    }

    /** Le serveur d'envoi, monté avec les réglages enregistrés (465 = SSL direct, sinon STARTTLS). */
    private function mailer(array $c)
    {
        config(['mail.mailers.'.self::MAILER => [
            'transport' => 'smtp', 'scheme' => (int) $c['port'] === 465 ? 'smtps' : 'smtp',
            'host' => $c['hote'], 'port' => (int) $c['port'], 'username' => $c['adresse'], 'password' => $c['mot_de_passe'],
            'timeout' => 20, 'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
        ]]);
        Mail::purge(self::MAILER);

        return Mail::mailer(self::MAILER);
    }

    /** Erreur du serveur d'envoi → phrase claire (le détail technique va dans le journal). */
    public static function expliquer(string $e): string
    {
        return match (true) {
            (bool) preg_match('/\b535\b|authentication|auth/i', $e) => 'Boîte mail refusée : adresse ou mot de passe faux (page Connexion e-mail).',
            (bool) preg_match('/Connection could not be established|getaddrinfo|timed out|Connection refused/i', $e) => 'Serveur d\'envoi injoignable : vérifiez le serveur, le port et Internet.',
            (bool) preg_match('/\b55[0-4]\b/', $e) => 'Adresse refusée par le serveur d\'envoi : vérifiez l\'adresse du destinataire.',
            default => 'L\'e-mail n\'est pas parti : '.mb_substr($e, 0, 200),
        };
    }
}
