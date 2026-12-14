<?php

use App\Services\Impression\ImpressionService;
use App\Services\Reprise\ImportAncienneBase;
use App\Services\Salles\PreReservationService;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Sms;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Pré-réservations dont la date limite est passée → « annule » (la salle est libérée).
// Les pages concernées le font aussi à l'ouverture, comme l'ancien index.php.
Artisan::command('queenpark:expirer-pre-reservations', function (PreReservationService $service) {
    $this->info($service->expirer().' pré-réservation(s) expirée(s).');
})->purpose('Clôture les pré-réservations dont la date limite est passée');

Schedule::command('queenpark:expirer-pre-reservations')->dailyAt('00:05');

// Messages WhatsApp : prépare ce qui manque (nouveaux contrats, paiements, rappels, prestataires, fêtes),
// puis envoie tout seul par l'API WhatsApp et par SMS si c'est allumé.
// Les rappels partent même si personne n'ouvre l'application (ancien cron_notifications.php).
Artisan::command('queenpark:notifications', function (Notifications $notifications) {
    $n = $notifications->synchroniser();
    $attente = DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->count();
    $mode = (CloudApi::config() ? 'API' : 'manuel').(Sms::config() ? ' + SMS' : '');
    $this->info(now()->format('Y-m-d H:i:s').' | nouveaux : '.max(0, $n).' | à envoyer : '.$attente.' | mode : '.$mode);
})->purpose('Prépare les messages WhatsApp qui manquent');

Schedule::command('queenpark:notifications')->everyFiveMinutes()->withoutOverlapping();

// Espace client : un code d'accès pour chaque numéro de contrat qui n'en a pas (anciens clients,
// contrats ajoutés directement en base). Les nouveaux contrats ont leur code dès l'enregistrement.
Artisan::command('queenpark:codes-espace-client', function () {
    $this->info(AccesEspaceClient::creerPourTous().' code(s) d\'accès créé(s).');
})->purpose('Crée les codes d\'accès de l\'espace client qui manquent');

Schedule::command('queenpark:codes-espace-client')->hourly()->withoutOverlapping();

// 🖨️ Impression automatique : ménage des impressions terminées depuis plus de 90 jours
Schedule::call(fn () => app(ImpressionService::class)->nettoyer())->name('impression:nettoyer')->dailyAt('03:30');

// 📦 Reprise des données de l'ancienne application QueenOnline (mapping validé, voir ImportAncienneBase).
// Efface les réservations et les paiements de cette base, garde le reste, puis importe l'ancienne base.
//   php artisan queenpark:importer-ancienne-base --source=quee_QueenDB --essai       (tout est annulé à la fin : compte rendu seulement)
//   php artisan queenpark:importer-ancienne-base --source=quee_QueenDB --confirmer   (après une sauvegarde)
// La base source doit être sur le même serveur MySQL. Clé de déchiffrement des champs « ENC1: » : --cle=fichier.php
// (par défaut storage/app/reprise/ancienne_cle.php, jamais envoyé sur GitHub), relevé lisible : --clair=fichier.json
Artisan::command('queenpark:importer-ancienne-base {--source= : base de l\'ancienne application} {--essai : tout annuler à la fin}
        {--confirmer : importer pour de vrai} {--cle= : fichier PHP qui retourne la fonction de déchiffrement} {--clair= : relevé lisible (JSON)}', function () {
    $source = (string) $this->option('source');
    if (! preg_match('/^[A-Za-z0-9_-]+$/', $source)) {
        $this->error('Indiquez la base de l\'ancienne application : --source=NOM');

        return 1;
    }
    $cible = config('database.connections.'.config('database.default'));
    if ($source === ($cible['database'] ?? null)) {
        $this->error('La source est la base de cette application.');

        return 1;
    }
    $essai = (bool) $this->option('essai');
    if (! $essai && ! $this->option('confirmer')) {
        $this->error('Ajoutez --essai pour un essai sans rien garder, ou --confirmer pour importer (faites une sauvegarde avant).');

        return 1;
    }
    config(['database.connections.ancienne' => array_merge($cible, ['database' => $source])]);
    DB::purge('ancienne');
    $cle = $this->option('cle') ?: storage_path('app/reprise/ancienne_cle.php');
    $this->info(($essai ? 'Essai' : 'Import')." de la base $source vers ".$cible['database'].'…');
    try {
        $import = new ImportAncienneBase('ancienne', is_file($cle) ? $cle : null, $this->option('clair') ?: null);
        $r = $import->executer($essai);
    } catch (Throwable $e) {
        $this->error("Import annulé, rien n'a changé : ".$e->getMessage());

        return 1;
    }
    $this->table(['', ''], collect($r)->map(fn ($v, $k) => [$k, $v])->values()->all());
    // Comparaison : chaque écart est à expliquer avant l'import réel
    $ecarts = 0;
    $this->newLine();
    $this->info('Comparaison ancienne base / nouvelle base');
    $this->table(['Contrôle', 'Ancienne', 'Nouvelle', 'Écart'], array_map(function ($l) use (&$ecarts) {
        $ecart = is_numeric($l[1]) && is_numeric($l[2]) ? round($l[2] - $l[1], 3) : null;
        $ecart && $ecarts++;

        return [$l[0], $l[1], $l[2], $ecart === null ? '' : ($ecart == 0 ? 'ok' : ($ecart > 0 ? '+' : '').$ecart)];
    }, $import->comparaison()));
    $ecarts ? $this->warn("$ecarts écart(s) : à vérifier avant l'import réel.") : $this->info('Aucun écart.');
    if (($r['champs chiffrés non lus'] ?? 0) > 0) {
        $this->warn($r['champs chiffrés non lus'].' champ(s) chiffré(s) « ENC1: » laissé(s) vide(s) : il faut la clé (--cle).');
    }
    $this->info($essai ? 'Essai terminé : rien n\'a été gardé.' : 'Import terminé.');

    return 0;
})->purpose('Importe les données de l\'ancienne application QueenOnline');
