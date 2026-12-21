<?php

namespace App\Providers;

use App\Http\Middleware\DemoEspaceClient;
use App\Models\Utilisateur;
use App\Services\EspaceClient\ContratsClient;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Contrats d'un numéro : lus une fois par requête
        $this->app->scoped(ContratsClient::class);
    }

    public function boot(): void
    {
        // En développement : erreur si on lit une relation non chargée ou un attribut absent.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Démo de l'espace client (écran de la remise du contrat) : aussi pour les mises à jour Livewire de ces pages
        Livewire::addPersistentMiddleware([DemoEspaceClient::class]);

        // 🔐 Une Gate par module : @can('salle'), ->can('salle'), Gate::authorize('salle')…
        // Les permissions sont relues en base à chaque requête (un retrait s'applique tout de suite).
        Gate::before(fn ($user) => $user instanceof Utilisateur && $user->estSuperAdmin() ? true : null);

        foreach (Permissions::cles() as $cle) {
            Gate::define($cle, fn ($user) => $user instanceof Utilisateur && $user->peutVoir($cle));
        }

        // Pages de gestion interdites aux comptes partenaires (lecture seule de leur planning).
        Gate::define('gerer', fn ($user) => $user instanceof Utilisateur && ! $user->estPartenaire() && ! $user->estServeur() && ! $user->estLectureSeule());

        // Connexions WhatsApp (Meta) et SMS : la clé permet d'envoyer au nom de Queen Park (et coûte des SMS du pack).
        // Modèles de messages : un onglet WhatsApp / SMS (permission « whatsapp ») et un onglet E-mail (permission « email »).
        Gate::define('messages-modeles', fn ($user) => $user instanceof Utilisateur && $user->peutVoirUne(['whatsapp', 'email']));

        // Grille tarifaire : la consulter (équipe des salles) ; la modifier demande « grille_tarifaire ».
        Gate::define('grille-consulter', fn ($user) => $user instanceof Utilisateur && $user->peutVoirUne(['salle', 'grille_tarifaire']));

        Gate::define('connexions', fn ($user) => $user instanceof Utilisateur && in_array($user->role, ['admin', 'super_admin'], true));

        // Notes aux services : publiées par les administrateurs (pas en lecture seule).
        Gate::define('notes-services', fn ($user) => $user instanceof Utilisateur && in_array($user->role, ['admin', 'super_admin'], true) && $user->peutVoir('service') && ! $user->estLectureSeule());
    }
}
