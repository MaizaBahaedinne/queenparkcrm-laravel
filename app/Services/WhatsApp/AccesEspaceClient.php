<?php

namespace App\Services\WhatsApp;

use App\Models\CompteClient;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Compte de l'espace client créé avec le contrat : l'identifiant et un mot de passe provisoire partent
 * dans le message WhatsApp « nouveau contrat » ({acces}) ; le client choisit son mot de passe à la première connexion.
 */
class AccesEspaceClient
{
    /** Adresse de l'espace client mise dans les messages (réglable dans WhatsApp > Textes). */
    public static function url(): string
    {
        $u = trim((string) Parametres::lire('url_espace_client', ''));

        return $u !== '' ? rtrim($u, '/').'/' : route('client.connexion');
    }

    /** Crée le compte, ou donne un nouveau mot de passe. Renvoie [identifiant, mot de passe en clair]. */
    public function creerOuReinitialiser(Reservation $r): array
    {
        $mdp = self::genererMotDePasse();
        $compte = CompteClient::where('id_reservation', $r->id)->first();
        if ($compte) {
            $compte->forceFill(['mot_de_passe' => Hash::make($mdp), 'doit_changer' => true, 'tentatives' => 0, 'bloque_jusqu' => null, 'actif' => true])->save();
            // Un message pas encore envoyé contient l'ancien mot de passe : on y met le nouveau
            foreach (['whatsapp_messages', 'sms_messages'] as $table) {
                DB::table($table)->where('id_reservation', $r->id)->whereNotIn('statut', ['envoye', 'ignore'])->where('message', 'like', '%Mot de passe : %')
                    ->get(['id', 'message'])->each(fn ($m) => DB::table($table)->where('id', $m->id)
                    ->update(['message' => preg_replace_callback('/(Mot de passe : )[^\r\n]*/u', fn ($x) => $x[1].$mdp, $m->message)]));
            }
            FileMessages::masquerMotDePasse();

            return [$compte->identifiant, $mdp];
        }
        $identifiant = $this->identifiantLibre($r);
        CompteClient::create(['id_reservation' => $r->id, 'identifiant' => $identifiant, 'mot_de_passe' => Hash::make($mdp)]);

        return [$identifiant, $mdp];
    }

    /** Texte {acces} des messages. */
    public static function bloc(string $identifiant, string $mdp): string
    {
        return "\n🔐 Votre espace client : ".self::url()."\n👤 Identifiant : $identifiant\n🔑 Mot de passe : $mdp\n(vous choisirez un nouveau mot de passe à la première connexion)";
    }

    /** Mot de passe facile à lire (sans 0/O ni 1/l/I). */
    public static function genererMotDePasse(int $longueur = 8): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        return collect(range(1, $longueur))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
    }

    /** « Ahmed & Sarra » → « ahmed.sarra », puis « ahmed.sarra2 »… s'il est déjà pris. */
    private function identifiantLibre(Reservation $r): string
    {
        $slug = fn (string $t) => trim(preg_replace('/\.+/', '.', preg_replace('/[^a-z0-9]+/', '.', strtolower(Str::ascii(html_entity_decode($t, ENT_QUOTES, 'UTF-8'))))), '.');
        $base = $slug((string) $r->noms_maries);
        if (strlen($base) < 3) {
            $base = $slug(trim($r->prenom_client.' '.$r->nom_client));
        }
        $base = substr(strlen($base) < 3 ? 'client' : $base, 0, 60);
        $id = $base;
        for ($i = 2; CompteClient::where('identifiant', $id)->exists(); $i++) {
            $id = $base.$i;
        }

        return $id;
    }
}
