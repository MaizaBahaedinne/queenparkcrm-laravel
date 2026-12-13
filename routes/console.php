<?php

use App\Services\Impression\ImpressionService;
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
