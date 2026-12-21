<?php

use App\Services\Impression\ImpressionService;
use App\Services\Lieux\ImportMariageTn;
use App\Services\Limousine\SuiviGps;
use App\Services\Meta\Traitement;
use App\Services\Reprise\ImportAncienneBase;
use App\Services\Salles\PreReservationService;
use App\Services\Vitrine\ImportBlog;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Sms;
use App\Support\Chanteurs;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Minishlink\WebPush\VAPID;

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

// 💬 Facebook / Instagram : reprend les messages et commentaires restés sans réponse (coupure, erreur passagère de Meta ou de Claude)
Artisan::command('queenpark:meta', function (Traitement $traitement) {
    $this->info($traitement->traiter().' événement(s) Facebook / Instagram traité(s).');
})->purpose('Répond aux messages et commentaires Facebook / Instagram en attente');

Schedule::command('queenpark:meta')->everyMinute()->withoutOverlapping();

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

// 🩹 Corrige un import déjà fait, sans rien effacer : type d'événement (« Marriage » était devenu « Événement »),
// wilaya (le gouvernorat de l'ancienne fiche client) et adresse (sans le gouvernorat). Mêmes --cle / --clair que l'import.
//   php artisan queenpark:corriger-reprise --source=quee_QueenDB --clair=releve.json --essai   puis   --confirmer
Artisan::command('queenpark:corriger-reprise {--source= : base de l\'ancienne application} {--essai : tout annuler à la fin}
        {--confirmer : corriger pour de vrai} {--cle= : fichier PHP qui retourne la fonction de déchiffrement} {--clair= : relevé lisible (JSON)}', function () {
    $source = (string) $this->option('source');
    $cible = config('database.connections.'.config('database.default'));
    if (! preg_match('/^[A-Za-z0-9_-]+$/', $source) || $source === ($cible['database'] ?? null)) {
        $this->error('Indiquez la base de l\'ancienne application : --source=NOM');

        return 1;
    }
    $essai = (bool) $this->option('essai');
    if (! $essai && ! $this->option('confirmer')) {
        $this->error('Ajoutez --essai pour voir sans rien garder, ou --confirmer pour corriger (faites une sauvegarde avant).');

        return 1;
    }
    config(['database.connections.ancienne' => array_merge($cible, ['database' => $source])]);
    DB::purge('ancienne');
    $cle = $this->option('cle') ?: storage_path('app/reprise/ancienne_cle.php');
    try {
        $r = (new ImportAncienneBase('ancienne', is_file($cle) ? $cle : null, $this->option('clair') ?: null))->corriger($essai);
    } catch (Throwable $e) {
        $this->error("Correction annulée, rien n'a changé : ".$e->getMessage());

        return 1;
    }
    $this->table(['', ''], collect($r)->map(fn ($v, $k) => [$k, $v])->values()->all());
    $this->info($essai ? 'Essai terminé : rien n\'a été gardé.' : 'Correction terminée.');

    return 0;
})->purpose('Corrige le type d\'événement, la wilaya et l\'adresse des données importées de l\'ancienne application');

// 🎤 Répare les chanteurs des troupes déjà importés (crochets, guillemets d'une liste JSON coupée aux virgules).
//   php artisan queenpark:reparer-chanteurs --essai   (montre seulement)   ·   php artisan queenpark:reparer-chanteurs
Artisan::command('queenpark:reparer-chanteurs {--essai : montrer sans rien changer}', function () {
    $officiels = Chanteurs::officiels();
    $n = 0;
    DB::table('reservations')->where('type_service', 'troupe')->whereNotNull('options_choisies')->orderBy('id')
        ->select(['id', 'options_choisies'])->chunkById(500, function ($lignes) use ($officiels, &$n) {
            foreach ($lignes as $l) {
                $opt = json_decode((string) $l->options_choisies, true);
                if (! is_array($opt) || ! array_key_exists('chanteurs', $opt)) {
                    continue;
                }
                $propres = Chanteurs::nettoyer(is_array($opt['chanteurs']) || is_string($opt['chanteurs']) ? $opt['chanteurs'] : [], $officiels);
                if ($propres === $opt['chanteurs']) {
                    continue;
                }
                $n++;
                if ($n <= 15) {
                    $this->line("#{$l->id} : ".json_encode($opt['chanteurs'], JSON_UNESCAPED_UNICODE).' → '.json_encode($propres, JSON_UNESCAPED_UNICODE));
                }
                if (! $this->option('essai')) {
                    $opt['chanteurs'] = $propres;
                    DB::table('reservations')->where('id', $l->id)->update(['options_choisies' => json_encode($opt, JSON_UNESCAPED_UNICODE)]);
                }
            }
        });
    $this->info($this->option('essai') ? "$n troupe(s) à réparer (essai : rien n'a changé)." : "$n troupe(s) réparée(s).");

    return 0;
})->purpose('Nettoie les noms des chanteurs des troupes importées');

// 📱 Clés VAPID des notifications push : créées une fois, écrites dans .env (la clé privée n'est jamais affichée).
// Changer les clés désabonne tous les téléphones : --remplacer seulement si la clé privée a fuité.
Artisan::command('queenpark:cles-push {--remplacer : remplace des clés déjà présentes}', function () {
    $fichier = base_path('.env');
    $env = is_file($fichier) ? (string) file_get_contents($fichier) : '';
    if (! $this->option('remplacer') && preg_match('/^QP_PUSH_PRIVEE=\S+/m', $env)) {
        $this->info('Les clés push existent déjà dans .env : rien à faire.');

        return 0;
    }
    $cles = VAPID::createVapidKeys();
    foreach (['QP_PUSH_PUBLIQUE' => $cles['publicKey'], 'QP_PUSH_PRIVEE' => $cles['privateKey']] as $nom => $valeur) {
        $env = preg_match("/^{$nom}=.*$/m", $env)
            ? preg_replace("/^{$nom}=.*$/m", $nom.'='.$valeur, $env)
            : rtrim($env, "\r\n")."\n{$nom}={$valeur}\n";
    }
    file_put_contents($fichier, $env);
    $this->info('Clés push créées dans .env. Lancez ensuite : php artisan config:clear (ou config:cache).');

    return 0;
})->purpose('Crée les clés VAPID des notifications push dans .env');

// 🛰 Pendant un trajet de la limousine : position du boîtier GPS lue toutes les 15 s et gardée (parcours sur la fiche),
// même si personne ne regarde la carte.
Artisan::command('queenpark:suivi-limousine', function (SuiviGps $gps) {
    if (! SuiviGps::actif() || SuiviGps::reservationsEnCours()->isEmpty()) {
        return 0;
    }
    $pas = (int) config('queenpark.limousine.gps.secondes');
    for ($i = 0, $n = intdiv(60, $pas); $i < $n; $i++) {
        Cache::forget('limousine:gps');
        $gps->position();
        if ($i < $n - 1) {
            sleep($pas);
        }
    }

    return 0;
})->purpose('Enregistre la position GPS de la limousine pendant ses trajets');

Schedule::command('queenpark:suivi-limousine')->everyMinute()->withoutOverlapping(2)->runInBackground();

// 📍 Lieux de l'annuaire mariage.com.tn (salles, hôtels, coiffeurs, hammams, maisons d'hôtes) → base des lieux. Relançable.
// Articles du blog préparés dans database/data/blog (trois langues + couverture), programmés à leur date.
Artisan::command('queenpark:importer-blog {--forcer : remplace aussi les articles déjà présents}', function (ImportBlog $import) {
    $b = $import->importer((bool) $this->option('forcer'));
    $this->info("{$b['crees']} créé(s), {$b['mis_a_jour']} mis à jour, {$b['ignores']} déjà présent(s), {$b['images']} couverture(s).");

    return 0;
})->purpose('Importe les articles du blog préparés (programmés chaque dimanche)');

Artisan::command('queenpark:importer-lieux {categories?* : salles-des-fetes, hotels, coiffeurs-femme, coiffeurs-homme, hammams, maisons-hotes (toutes si vide)}', function (ImportMariageTn $import) {
    try {
        $rapport = $import->importer($this->argument('categories'));
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->table(['Catégorie', 'Reçus', 'Créés', 'Mis à jour', 'Ignorés (sans point GPS)'],
        collect($rapport)->map(fn ($r, $c) => [$c, $r['recus'], $r['crees'], $r['mis_a_jour'], $r['ignores']])->values()->all());

    return 0;
})->purpose("Importe les lieux de l'annuaire mariage.com.tn dans la base des lieux");
