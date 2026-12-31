<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\Annulations\FeuilleController;
use App\Http\Controllers\Apporteur\AccesDirectController as AccesDirectApporteur;
use App\Http\Controllers\Client\AccesDirectController;
use App\Http\Controllers\Client\DocumentsController as DocumentsClientController;
use App\Http\Controllers\Client\FichiersController as FichiersClientController;
use App\Http\Controllers\Impression\OutilsController as OutilsImpression;
use App\Http\Controllers\Invitation\CarteController as InvitationCarteController;
use App\Http\Controllers\JourJ\DechargeController;
use App\Http\Controllers\Limousine\EvenementsController as EvenementsLimousine;
use App\Http\Controllers\Limousine\ImpressionController as ImpressionLimousine;
use App\Http\Controllers\Messages\FichierController as FichierMessageController;
use App\Http\Controllers\PreReservations\FicheController as FichePreReservation;
use App\Http\Controllers\Salaires\RecuAvanceController;
use App\Http\Controllers\Salles\ContratLocationController;
use App\Http\Controllers\Salles\DocumentsSalleController;
use App\Http\Controllers\Salles\EvenementsController;
use App\Http\Controllers\Satisfaction\DiaporamaController as DiaporamaSatisfaction;
use App\Http\Controllers\Satisfaction\PhotoController as PhotoSatisfaction;
use App\Http\Controllers\ServicesLies\EvenementsController as EvenementsServices;
use App\Http\Controllers\ServicesLies\ImpressionController as ImpressionServices;
use App\Http\Controllers\SessionVerrouController;
use App\Livewire\Annulations;
use App\Livewire\Apporteur;
use App\Livewire\Client;
use App\Livewire\Communication;
use App\Livewire\Crm;
use App\Livewire\Disponibilite;
use App\Livewire\Emails;
use App\Livewire\Equipe;
use App\Livewire\Impression;
use App\Livewire\Lieux\Page;
use App\Livewire\Limousine;
use App\Livewire\Messages;
use App\Livewire\Meta;
use App\Livewire\Notifications\Liste as ListeNotifications;
use App\Livewire\Notifications\Reglages;
use App\Livewire\Partenaire;
use App\Livewire\Personnel;
use App\Livewire\PreReservations;
use App\Livewire\Revenus;
use App\Livewire\Salaires;
use App\Livewire\Salles;
use App\Livewire\Satisfaction;
use App\Livewire\Sav;
use App\Livewire\ScanCin\Telephone;
use App\Livewire\Serveur;
use App\Livewire\ServicesLies;
use App\Livewire\SiteVitrine;
use App\Livewire\Sms;
use App\Livewire\Statistiques;
use App\Livewire\Tarifs;
use App\Livewire\WhatsApp;
use App\Services\ServicesLies\ServiceLieService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Espace du personnel
|--------------------------------------------------------------------------
*/
// 🌐 Site vitrine public : en premier, pour que son sous-domaine passe avant les pages du personnel
require __DIR__.'/vitrine.php';

// Site vitrine sur son propre domaine : « / » du domaine du personnel mène à son accueil.
if (config('queenpark.vitrine.domaine')) {
    Route::redirect('/', '/accueil');
}

Route::middleware('guest:web')->group(function () {
    Route::livewire('/connexion', Personnel\Connexion::class)->name('connexion');
});

Route::middleware('auth:web')->group(function () {
    // « / » est le site vitrine : l'accueil du personnel (redirection vers son écran) est sur /accueil.
    Route::get('/accueil', AccueilController::class)->name('accueil');

    Route::livewire('/tableau-de-bord', Personnel\TableauDeBord::class)
        ->middleware('can:dashboard')
        ->name('tableau-de-bord');

    // 📅 Disponibilité d'un service à une date (ancien disponibilite.php) : les droits sont vérifiés dans la page
    Route::livewire('/disponibilite', Disponibilite\Page::class)->name('disponibilite');

    // Salles : planning, nouveau contrat, fiche du contrat
    Route::middleware('can:salle')->group(function () {
        Route::livewire('/salles', Salles\Planning::class)->name('salles');
        Route::get('/salles/evenements', EvenementsController::class)->name('salles.evenements');
        Route::livewire('/salles/nouveau', Salles\NouveauContrat::class)->middleware('can:gerer')->name('salles.nouveau');
    });
    Route::livewire('/contrats/{reservation}', Salles\FicheContrat::class)->whereNumber('reservation')->name('contrats.fiche');
    Route::get('/contrats/{reservation}/contrat-location', ContratLocationController::class)->whereNumber('reservation')->name('contrats.location');
    // Remise du contrat au client : checklist de l'employé + écran tourné vers le client (deuxième écran)
    Route::livewire('/contrats/{reservation}/remise', Salles\RemiseContrat::class)->whereNumber('reservation')->name('contrats.remise');
    Route::livewire('/contrats/{reservation}/ecran-client', Salles\EcranClient::class)->whereNumber('reservation')->name('contrats.ecran');
    Route::get('/contrats/{reservation}/{document}', DocumentsSalleController::class)->whereNumber('reservation')->whereIn('document', DocumentsSalleController::DOCUMENTS)->name('contrats.document');
    Route::get('/contrats/{reservation}/decharge', [DechargeController::class, 'equipe'])->whereNumber('reservation')->middleware('can:salle')->name('contrats.decharge');

    // Pré-réservations : liste, puis validation en contrat / date limite / annulation
    // 🎯 CRM : prospects
    Route::middleware('can:crm')->group(function () {
        Route::livewire('/crm/clients', Crm\Clients::class)->name('crm.clients');
        Route::livewire('/crm/prospects', Crm\Prospects::class)->name('crm.prospects');
        Route::livewire('/crm/prospects/{prospect}', Crm\FicheProspect::class)->whereNumber('prospect')->name('crm.prospects.fiche');
    });
    Route::livewire('/pre-reservations', PreReservations\Liste::class)->middleware('can:pre_reservation')->name('pre-reservations');
    Route::livewire('/pre-reservations/{reservation}', PreReservations\Valider::class)->whereNumber('reservation')->name('pre-reservations.valider');
    Route::get('/pre-reservations/{reservation}/fiche', FichePreReservation::class)->whereNumber('reservation')->name('pre-reservations.fiche');

    // Annulations : liste, feuille à signer, reprogrammation d'un contrat annulé
    Route::livewire('/annulations', Annulations\Liste::class)->middleware('can:annulation')->name('annulations');
    Route::get('/annulations/{reservation}/feuille', FeuilleController::class)->whereNumber('reservation')->middleware('can:annulation')->name('annulations.feuille');
    Route::livewire('/annulations/{reservation}/reprogrammer', Annulations\Reprogrammer::class)->whereNumber('reservation')->name('annulations.reprogrammer');

    // Limousine : planning, nouvelle réservation (externe ou depuis un contrat), fiche, documents, caisse
    Route::middleware('can:limousine')->group(function () {
        Route::livewire('/limousine', Limousine\Planning::class)->name('limousine');
        Route::get('/limousine/evenements', EvenementsLimousine::class)->name('limousine.evenements');
        // partenaires apporteurs (hôtels, agences…) qui réservent pour leurs clients
        Route::livewire('/limousine/partenaires', Limousine\Partenaires::class)->name('limousine.partenaires');
        Route::livewire('/limousine/partenaires/{apporteur}', Limousine\PartenaireFiche::class)->whereNumber('apporteur')->name('limousine.partenaire');
    });
    Route::livewire('/limousine/nouvelle', Limousine\Nouvelle::class)->middleware('can:gerer')->name('limousine.nouvelle');
    Route::livewire('/limousine/caisse', Limousine\Caisse::class)->middleware('can:caisse_limousine')->name('limousine.caisse');
    Route::livewire('/limousine/{reservation}', Limousine\Fiche::class)->whereNumber('reservation')->name('limousine.fiche');
    Route::get('/limousine/{reservation}/contrat', [ImpressionLimousine::class, 'contrat'])->whereNumber('reservation')->name('limousine.contrat');
    Route::get('/limousine/{reservation}/recu', [ImpressionLimousine::class, 'recu'])->whereNumber('reservation')->name('limousine.recu');

    // Troupe, artiste (prestation), photographe : même fonctionnement, une route par service
    foreach (ServiceLieService::TYPES as $type) {
        Route::livewire("/$type", ServicesLies\Planning::class)->defaults('type', $type)->middleware("can:$type")->name($type);
        Route::get("/$type/evenements", EvenementsServices::class)->defaults('type', $type)->middleware("can:$type")->name("$type.evenements");
        Route::livewire("/$type/nouveau", ServicesLies\Nouveau::class)->defaults('type', $type)->middleware('can:gerer')->name("$type.nouveau");
    }
    Route::livewire('/services/{reservation}', ServicesLies\Fiche::class)->whereNumber('reservation')->name('services.fiche');
    Route::get('/services/{reservation}/contrat', [ImpressionServices::class, 'contrat'])->whereNumber('reservation')->name('services.contrat');
    Route::get('/services/{reservation}/recu', [ImpressionServices::class, 'recu'])->whereNumber('reservation')->name('services.recu');

    // Tarifs & artistes : artistes, packs photo, chanteurs, tarifs des musiciens
    Route::livewire('/tarifs', Tarifs\Catalogues::class)->middleware('can:artiste')->name('tarifs');
    Route::livewire('/grille-tarifaire', Tarifs\Grille::class)->middleware('can:grille-consulter')->name('tarifs.grille');

    // Revenus (tous les paiements) et statistiques
    Route::livewire('/revenus', Revenus\Liste::class)->middleware('can:revenu')->name('revenus');
    Route::livewire('/statistiques', Statistiques\Tableau::class)->middleware('can:statistiques')->name('statistiques');
    Route::livewire('/statistiques/espace-client', Statistiques\EspaceClient::class)->middleware('can:statistiques')->name('statistiques.espace-client');

    // Équipe & accès : personnel (permission « service ») et comptes de connexion (« utilisateur »)
    Route::livewire('/equipe', Equipe\Page::class)->name('equipe');

    // Salaires du personnel mensuel : avances du cycle (06 → 05) et reçu à signer
    Route::livewire('/salaires', Salaires\Liste::class)->middleware('can:comptabilite')->name('salaires');
    Route::get('/salaires/{serveur}/recu', RecuAvanceController::class)->whereNumber('serveur')->middleware('can:comptabilite')->name('salaires.recu');

    // Satisfaction : notes par salle, évaluations de fin de soirée (photos de l'écran diaporama), avis des mariés
    // 📍 Base des lieux (coiffeurs, hôtels, salles…) pour les trajets et les services
    Route::livewire('/lieux', Page::class)->middleware('can:lieux')->name('lieux');
    // 🏛 Gestion des salles : nom, active, type d'espace (filtre du site), capacité
    Route::livewire('/gestion-salles', Salles\Gestion::class)->middleware('can:gestion_salles')->name('salles.gestion');

    // 🔔 Mes notifications : ce que je reçois, sur la cloche et sur mon téléphone
    Route::livewire('/notifications', ListeNotifications::class)->name('notifications');
    Route::livewire('/mes-notifications', Reglages::class)->name('notifications.reglages');

    Route::livewire('/satisfaction', Satisfaction\Page::class)->middleware('can:satisfaction')->name('satisfaction');
    Route::get('/satisfaction/{satisfaction}/photo', PhotoSatisfaction::class)->whereNumber('satisfaction')->name('satisfaction.photo');
    Route::get('/diaporama', DiaporamaSatisfaction::class)->middleware('can:satisfaction')->name('diaporama');
    Route::livewire('/site-vitrine', SiteVitrine\Page::class)->middleware('can:vitrine')->name('site-vitrine');

    // Messages clients : discussions depuis l'espace client, demandes importantes du jour J, photos et vidéos
    Route::livewire('/messages', Messages\Liste::class)->middleware('can:messages')->name('messages');
    Route::livewire('/messages/{reservation}', Messages\Discussion::class)->whereNumber('reservation')->middleware('can:messages')->name('messages.discussion');
    Route::livewire('/sav', Sav\Page::class)->middleware('can:messages')->name('sav');
    Route::get('/messages/fichiers/{fichier}', FichierMessageController::class)->whereNumber('fichier')->middleware('can:messages')->name('messages.fichier');

    // WhatsApp : messages préparés tout seuls (clients, prestataires, administration, fêtes), envoyés d'un clic
    Route::livewire('/whatsapp', WhatsApp\Page::class)->middleware('can:whatsapp')->name('whatsapp');
    Route::livewire('/whatsapp/connexion', WhatsApp\Connexion::class)->middleware('can:connexions')->name('whatsapp.connexion');
    Route::livewire('/sms', Sms\Page::class)->middleware('can:whatsapp')->name('sms');
    Route::livewire('/sms/connexion', Sms\Connexion::class)->middleware('can:connexions')->name('sms.connexion');
    // Facebook & Instagram : l'IA répond aux messages et commentaires ; l'équipe suit et reprend la main
    Route::livewire('/facebook-instagram', Meta\Conversations::class)->middleware('can:whatsapp')->name('meta.conversations');
    Route::livewire('/facebook-instagram/connexion', Meta\Connexion::class)->middleware('can:connexions')->name('meta.connexion');
    Route::livewire('/modeles-messages', Communication\Modeles::class)->middleware('can:messages-modeles')->name('modeles');
    Route::livewire('/emails', Emails\Page::class)->middleware('can:email')->name('emails');
    Route::livewire('/emails/connexion', Emails\Connexion::class)->middleware('can:connexions')->name('emails.connexion');
    Route::livewire('/impression', Impression\Page::class)->middleware('can:connexions')->name('impression');
    Route::get('/impression/outils/{fichier}', OutilsImpression::class)->whereIn('fichier', OutilsImpression::FICHIERS)->middleware('can:connexions')->name('impression.outil');

    // Espace des partenaires (troupe, chauffeur de la limousine, photographe, artiste) : leur planning, comme l'ancienne application
    Route::livewire('/espace/troupe/catalogue', Partenaire\Catalogue::class)->name('partenaire.catalogue');
    Route::livewire('/espace/{service}', Partenaire\Espace::class)->whereIn('service', Permissions::SERVICES_PARTENAIRES)->name('partenaire.espace');

    // Espace des serveurs (comptes « serveur ») : leurs soirées, entrées / sorties, évaluation & décharge
    Route::prefix('serveur')->name('serveur.')->group(function () {
        Route::livewire('/', Serveur\Accueil::class)->name('accueil');
        Route::livewire('/equipe', Serveur\Equipe::class)->name('equipe');
        Route::livewire('/soirees/{reservation}', Serveur\Soiree::class)->whereNumber('reservation')->name('soiree');
        Route::get('/soirees/{reservation}/decharge', [DechargeController::class, 'serveur'])->whereNumber('reservation')->name('soiree.decharge');
        Route::get('/soirees/{reservation}/photo', [DechargeController::class, 'photoServeur'])->whereNumber('reservation')->name('soiree.photo');
    });

    // Modules pas encore migrés : page d'attente avec un lien vers l'ancienne application.
    Route::livewire('/module/{module}', Personnel\ModuleAMigrer::class)->name('module');

    Route::view('/aucun-acces', 'personnel.aucun-acces')->name('aucun-acces');

    // 🔒 Écran verrouillé (PC sans activité) : verrouiller / déverrouiller avec le mot de passe
    Route::post('/session/verrouiller', [SessionVerrouController::class, 'verrouiller'])->name('session.verrouiller');
    Route::post('/session/deverrouiller', [SessionVerrouController::class, 'deverrouiller'])->name('session.deverrouiller');

    Route::post('/deconnexion', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('connexion');
    })->name('deconnexion');
});

/*
|--------------------------------------------------------------------------
| Espace client
|--------------------------------------------------------------------------
*/
// Scan de la pièce d'identité par téléphone (QR code du formulaire de contrat : lien secret de 15 minutes, sans connexion)
Route::get('/scan-cin/{jeton}', Telephone::class)->where('jeton', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('scan-cin');
// Course de la limousine : le client partage sa position en direct avec le chauffeur (lien secret envoyé par le chauffeur)
Route::get('/ma-limousine/{jeton}', Limousine\PartagePosition::class)->where('jeton', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('limousine.partage');
// Carte d'invitation en ligne partagée par le couple (lien secret, public)
Route::get('/invitation/{jeton}', InvitationCarteController::class)->where('jeton', '[A-Za-z0-9]{32}')->middleware('throttle:120,1')->name('invitation');

/*
|--------------------------------------------------------------------------
| Espace des partenaires apporteurs (hôtels, agences, organisateurs…)
|--------------------------------------------------------------------------
| Connexion : numéro + code à 6 chiffres (comme l'espace client). Demandes de limousine, réservations
| avec le prix et le reste à payer, et la voiture en direct pendant la course.
*/
Route::prefix('espace-partenaire')->name('apporteur.')->group(function () {
    Route::get('/acces/{telephone}/{cle}', AccesDirectApporteur::class)->where(['telephone' => '[2-9][0-9]{7}', 'cle' => '[a-f0-9]{32}'])
        ->middleware('throttle:20,1')->name('acces');
    Route::middleware('guest:apporteur')->group(function () {
        Route::livewire('/connexion', Apporteur\Connexion::class)->name('connexion');
    });
    Route::middleware('auth:apporteur')->group(function () {
        Route::livewire('/', Apporteur\Accueil::class)->name('accueil');
        Route::livewire('/demande', Apporteur\NouvelleDemande::class)->name('demande');
        Route::post('/deconnexion', function (Request $request) {
            Auth::guard('apporteur')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('apporteur.connexion');
        })->name('deconnexion');
    });
});

Route::prefix('espace-client')->name('client.')->group(function () {
    // Accès direct (lien ou QR code du contrat) : connecte le numéro sans taper le code
    Route::get('/acces/{telephone}/{cle}', AccesDirectController::class)->where(['telephone' => '[2-9][0-9]{7}', 'cle' => '[a-f0-9]{32}'])
        ->middleware('throttle:20,1')->name('acces');
    Route::middleware('guest:client')->group(function () {
        Route::livewire('/connexion', Client\Connexion::class)->name('connexion');
    });

    // client.demo : l'écran client de la remise du contrat montre ces pages en démo (lecture seule)
    Route::middleware(['client.demo', 'auth:client', 'client.mot-de-passe', 'client.journal'])->group(function () {
        Route::livewire('/', Client\Accueil::class)->name('accueil');
        Route::livewire('/contrats/{contrat}', Client\Contrat::class)->whereNumber('contrat')->name('contrat');
        Route::livewire('/messagerie', Client\Messagerie::class)->name('messagerie');
        Route::livewire('/documents', Client\Documents::class)->name('documents');
        Route::get('/documents/{reservation}/decharge/photo', [DocumentsClientController::class, 'photo'])->whereNumber('reservation')->name('document.photo');
        Route::get('/documents/{reservation}/{document}', DocumentsClientController::class)->whereNumber('reservation')->whereAlpha('document')->name('document');
        Route::livewire('/preparation', Client\Preparation::class)->name('preparation');
        Route::livewire('/service-apres-vente', Client\Sav::class)->name('sav');
        Route::livewire('/avis', Client\Avis::class)->name('avis');
        Route::livewire('/invitations', Client\Invitations::class)->name('invitations');
        Route::livewire('/soiree', Client\Soiree::class)->name('soiree');
        Route::get('/soiree/decharge', [DechargeController::class, 'client'])->name('soiree.decharge');
        Route::get('/soiree/photo', [DechargeController::class, 'photoClient'])->name('soiree.photo');
        Route::livewire('/limousine/{limousine}', Client\Limousine::class)->whereNumber('limousine')->name('limousine');
        Route::post('/televerser', [FichiersClientController::class, 'televerser'])->middleware('throttle:600,1')->name('televerser');
        Route::get('/fichiers/{fichier}', [FichiersClientController::class, 'voir'])->whereNumber('fichier')->name('fichier');

        Route::post('/deconnexion', function (Request $request) {
            Auth::guard('client')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('client.connexion');
        })->name('deconnexion');
    });
});
