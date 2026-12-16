<?php

namespace App\Services\WhatsApp;

use App\Support\Telephone;
use Illuminate\Support\Facades\DB;

/**
 * File des messages WhatsApp (table whatsapp_messages), comme l'ancienne application :
 *  - chaque message a une clé unique (`cle`) : relancer la préparation n'ajoute jamais deux fois le même ;
 *  - `groupe` = même opération (ex. « creation:53 ») : un numéro qui a plusieurs rôles ne reçoit qu'un message ;
 *  - statuts : en_attente · erreur · numero_invalide · envoye · ignore ;
 *  - le SMS a son propre texte, plus court (whatsapp_modeles.texte_sms) : rempli avec les variables du dernier
 *    texte() du même modèle (texte() puis enfiler(), toujours dans cet ordre) ; vide = le texte WhatsApp.
 */
class FileMessages
{
    public const STATUTS = [
        'en_attente' => 'À envoyer', 'erreur' => 'Erreur', 'numero_invalide' => 'Numéro manquant', 'envoye' => 'Envoyé', 'ignore' => 'Ignoré',
    ];

    /** @var array<string, ?string> */
    private array $modeles = [];

    /** @var array<string, ?string> textes SMS, par modèle */
    private array $textesSms = [];

    /** @var array<string, array> variables du dernier texte() de chaque modèle */
    private array $vars = [];

    /** Texte d'un modèle actif, avec {variables} remplacées ; null si le modèle est désactivé ou absent. */
    public function texte(string $code, array $vars): ?string
    {
        if (! array_key_exists($code, $this->modeles)) {
            $this->modeles[$code] = DB::table('whatsapp_modeles')->where('code', $code)->where('actif', 1)->value('texte');
        }
        if ($this->modeles[$code] === null) {
            return null;
        }
        $this->vars[$code] = $vars;

        return self::remplir($this->modeles[$code], $vars);
    }

    /** Texte SMS du modèle, avec les variables de son dernier texte() ; null : pas de texte SMS à part. */
    public function texteSms(string $code): ?string
    {
        if (! isset($this->vars[$code])) {
            return null;
        }
        if (! array_key_exists($code, $this->textesSms)) {
            $t = trim((string) DB::table('whatsapp_modeles')->where('code', $code)->value('texte_sms'));
            $this->textesSms[$code] = $t !== '' ? $t : null;
        }

        return $this->textesSms[$code] === null ? null : self::remplir($this->textesSms[$code], $this->vars[$code]);
    }

    private static function remplir(string $modele, array $vars): string
    {
        return strtr($modele, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    }

    /** Ajoute un message (une seule fois par clé). Renvoie true s'il est ajouté. */
    public function enfiler(string $cle, string $type, ?int $idReservation, string $destinataire, string $source, mixed $telBrut, string $message, ?string $groupe = null): bool
    {
        $tel = Telephone::whatsappAncien($telBrut === null ? null : (string) $telBrut);
        if ($groupe !== null && $tel !== null
            && DB::table('whatsapp_messages')->where('groupe', $groupe)->where('telephone', $tel)->where('cle', '<>', $cle)->where('statut', '<>', 'ignore')->exists()) {
            return false;
        }

        $ajoute = DB::table('whatsapp_messages')->insertOrIgnore([
            'cle' => $cle, 'type' => $type, 'id_reservation' => $idReservation, 'destinataire' => mb_substr($destinataire, 0, 255),
            'source' => $source, 'telephone' => $tel, 'telephone_brut' => $telBrut === null ? null : mb_substr((string) $telBrut, 0, 100),
            'message' => $message, 'statut' => $tel ? 'en_attente' : 'numero_invalide', 'groupe' => $groupe,
        ]) > 0;
        if ($ajoute) {
            // Le même en SMS (si le canal est allumé pour ce destinataire)
            app(Sms::class)->enfiler($cle, $type, $idReservation, $destinataire, $source, $tel, $telBrut === null ? null : (string) $telBrut, $this->texteSms($type) ?? $message);
        }

        return $ajoute;
    }

    /**
     * Lien WhatsApp avec le texte prêt (envoi à la main).
     * Pas de wa.me ni api.whatsapp.com : leur page intermédiaire abîme les émojis.
     */
    public static function lien(string $tel, string $texte, string $via = 'web'): string
    {
        $q = 'phone='.rawurlencode($tel).'&text='.rawurlencode($texte);

        return $via === 'app' ? 'whatsapp://send?'.$q : 'https://web.whatsapp.com/send?'.$q;
    }

    /**
     * Le code d'accès (ou l'ancien mot de passe provisoire) du client ne reste pas dans les messages enregistrés.
     * Sans contrat : messages déjà envoyés ou ignorés. Avec un contrat : tous ses messages.
     */
    public static function masquerMotDePasse(?int $idReservation = null): int
    {
        $n = 0;
        foreach (['whatsapp_messages', 'sms_messages'] as $table) {
            DB::table($table)->where(fn ($q) => $q->where('message', 'like', '%Mot de passe : %')->orWhere('message', 'like', "%Code d'accès : %"))
                ->when($idReservation, fn ($q) => $q->where('id_reservation', $idReservation), fn ($q) => $q->whereIn('statut', ['envoye', 'ignore']))
                ->select('id', 'message')->orderBy('id')->each(function ($m) use ($table, &$n) {
                    $masque = preg_replace('/((?:Mot de passe|Code d\'accès) : )(?!••••••)[^\r\n]*/u', '$1••••••', $m->message);
                    if ($masque !== $m->message) {
                        DB::table($table)->where('id', $m->id)->update(['message' => $masque]);
                        $n++;
                    }
                });
        }

        return $n;
    }

    /** Messages dont le numéro manquait : on relit le numéro du destinataire (il a peut-être été corrigé). */
    public function relireNumeros(): int
    {
        $sources = DB::table('whatsapp_messages')->where('statut', 'numero_invalide')->distinct()->pluck('source');
        if ($sources->isEmpty()) {
            return 0;
        }
        $parType = $sources->groupBy(fn ($s) => explode(':', (string) $s, 2)[0]);
        $brut = [];
        if ($parType->has('client')) {
            $ids = $parType['client']->map(fn ($s) => (int) explode(':', $s, 2)[1]);
            foreach (DB::table('reservations')->whereIn('id', $ids)->selectRaw("id, COALESCE(NULLIF(whatsapp, ''), telephone) AS t")->get() as $r) {
                $brut['client:'.$r->id] = $r->t;
            }
        }
        if ($parType->has('admin')) {
            foreach (DB::table('whatsapp_admins')->get(['id', 'telephone']) as $a) {
                $brut['admin:'.$a->id] = $a->telephone;
            }
        }
        foreach (Contacts::index() as $type => $liste) {
            if ($parType->has($type)) {
                foreach ($liste as $c) {
                    $brut[$type.':'.$c->id] = $c->telephone;
                }
            }
        }
        $n = 0;
        foreach ($sources as $src) {
            if ($tel = Telephone::whatsappAncien($brut[$src] ?? null)) {
                $n += DB::table('whatsapp_messages')->where('source', $src)->where('statut', 'numero_invalide')
                    ->update(['telephone' => $tel, 'telephone_brut' => (string) $brut[$src], 'statut' => 'en_attente']);
            }
        }
        // Le SMS du même message suit le numéro corrigé
        DB::statement("UPDATE sms_messages s JOIN whatsapp_messages w ON w.cle = s.cle SET s.telephone = w.telephone, s.statut = 'en_attente'
            WHERE s.statut = 'numero_invalide' AND w.telephone IS NOT NULL");

        return $n;
    }
}
