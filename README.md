# Queen Park CRM (Laravel)

Nouvelle version de l'application Queen Park : Laravel 13, Livewire 4 et Tailwind CSS 4.
Charte graphique : violet `#4b1f5c` et blanc.

L'ancienne application (PHP sans framework) se trouve dans `../queenparkcrm`.
Elle reste en service jusqu'à ce que chaque module soit migré ici et validé.

## Prérequis

- PHP 8.5, installé dans `C:\php8.5`
- Composer 2
- Node.js 24 ou plus récent
- MariaDB 10.4 (XAMPP), qui écoute sur le **port 3307**

## Installation

```bash
C:\php8.5\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install
npm install && npm run build
cp .env.example .env
C:\php8.5\php.exe artisan key:generate
C:\php8.5\php.exe artisan migrate --seed   # base vide : schéma + données de démonstration
C:\php8.5\php.exe artisan serve             # http://127.0.0.1:8000
```

Comptes de démonstration créés par le seeder :

| Espace | Identifiant | Mot de passe | Profil |
|---|---|---|---|
| Personnel | admin@queenpark.test | admin1234 | super_admin |
| Personnel | accueil@queenpark.test | accueil1234 | dashboard, salle, pre_reservation |
| Personnel | troupe@queenpark.test | troupe1234 | partenaire troupe |
| Client (`/espace-client`) | sarra.youssef | client1234 | contrat de démonstration |

## Base de données

La migration `2026_12_07_000001_create_queenpark_schema.php` reproduit les versions 1 à 27 de l'ancien schéma.
Elle n'utilise pas les tables Laravel par défaut : les comptes du personnel sont dans `utilisateurs`, ceux des clients dans `clients_comptes`.

Chaque table est créée **uniquement si elle n'existe pas**. Pour travailler sur les vraies données :

1. Restaurer une sauvegarde de `queen-park-v2` dans une **copie** de la base.
2. Mettre le nom de cette copie dans `DB_DATABASE`.
3. Lancer `php artisan migrate`. Seules les tables Laravel sont ajoutées : sessions, cache, jobs.

Ne jamais lancer `migrate:fresh` ni `--seed` sur la vraie base.

## Tests

Les tests utilisent la base MySQL `queenpark_laravel_test`, à créer vide.

```bash
C:\php8.5\php.exe artisan test
```

## État de la migration

| Partie | État |
|---|---|
| Schéma (36 tables), modèles principaux | Fait |
| Connexion du personnel (blocage après 5 essais), permissions par module | Fait |
| Espace client : connexion, mot de passe provisoire ; accueil (compte à rebours, contrat et options, services, paiements et date limite, contact) ; discussion avec Queen Park (texte, photos et vidéos envoyées en morceaux, même qualité, 10 messages par jour) ; « Votre soirée » à partir du jour J (équipe, entrées, avis et réclamation après la soirée, décharge à imprimer) ; localisation de la limousine sur la carte (point 1, 2… pour le chauffeur) | Fait |
| Tableau de bord | Fait |
| Salles : planning, nouveau contrat ou pré-réservation, fiche du contrat, paiements | Fait |
| Pré-réservations : liste, validation en contrat, date limite, annulation | Fait |
| Annulations : annuler un contrat ou un service, feuille à signer, liste, reprogrammation | Fait |
| Limousine : planning, réservation (client externe ou depuis un contrat), carte, fiche, contrat et reçu imprimables, caisse | Fait |
| Troupe, artiste (prestation), photographe : planning, réservation (client externe ou depuis un contrat), prix proposé selon les tarifs, fiche, paiements, contrat de la troupe et reçu, annulation | Fait |
| Partenaires (troupe, artiste, photographe) : leur planning, sans les montants | Fait |
| Tarifs & artistes : artistes, packs photo, chanteurs (photo recadrable, WhatsApp, couleur), tarifs des musiciens ; renommer met à jour les réservations | Fait |
| Revenus : tous les paiements, par service, recherche, période, total affiché | Fait |
| Statistiques : salles (payé, reste, masrouf, salaires, résultat, comparaison entre années), comptes, prestataires ; impression | Fait |
| Équipe & accès : personnel et serveurs (photo, appareil photo, salaire, chef d'équipe, compte créé avec), comptes de connexion et pages autorisées | Fait |
| Salaires : personnel mensuel, avances du cycle (06 → 05, remise à zéro automatique), correction, reçu d'avance à signer | Fait |
| Satisfaction : moyennes par salle, évaluations de fin de soirée et photos de l'écran diaporama, avis et réclamations des mariés | Fait |
| Messages clients : discussions (à traiter / toutes, recherche), réponse, demande notée au bureau, « important » rappelé le jour J et « C'est bon », photos et vidéos du client ; bouton sur les fiches, nombre de non lus dans le menu | Fait |
| WhatsApp (étape 1) : messages préparés tout seuls (contrats + accès espace client, paiements, rappel du reste, prestataires nouveau / modifié / annulé / J-1, chauffeur jour J, administration, fêtes), envoi d'un clic par lien WhatsApp, numéros manquants, historique, textes modifiables ; commande `queenpark:notifications` toutes les 5 minutes (`php artisan schedule:work` ou tâche planifiée) | Fait |
| WhatsApp (étape 2) : SMS (copie des messages selon les destinataires choisis, envoi un par un ou « Envoyer tout »), Connexion SMS (fournisseur libre : adresse avec `{cle}` `{to}` `{from}` `{message}`, test, allumer), Connexion WhatsApp (API Cloud de Meta : clé, test, textes envoyés à Meta pour approbation, envoi automatique) ; les clés sont chiffrées dans `storage/app/reglages` (disque `reglages`, variable `QP_DOSSIER_REGLAGES`) | Fait |
| Jour J sur la fiche d'un contrat de salle : équipe des serveurs, entrées, évaluation & décharge de fin de soirée avec la photo (imprimable), avis du couple, compte de l'espace client (créer, nouveau mot de passe, désactiver) ; alerte 📌 des demandes importantes du jour en haut de toutes les pages | Fait |
| Espace des serveurs (`/serveur`) : soirées à venir selon le profil (chef d'équipe 30 jours, personnel mensuel 7 jours sans ouvrir, serveur : ses soirées), choix de l'équipe et demandes importantes 📌 pour le chef, entrées puis sorties (le consommé est calculé, tout se ferme ensuite), évaluation & décharge une seule fois avec photo | Fait |
| Barre du haut des pages de l'équipe : 📌 demandes du jour J, 🔔 notifications (impayés à 30 jours, pré-réservations à date limite proche, WhatsApp à envoyer), 💬 messages des clients non lus, avatar et menu du compte (mon profil : nom et photo dans `public/uploads/avatars` ; mot de passe ; déconnexion) | Fait |
| Contrat de location à imprimer (`/contrats/{id}/contrat-location`, A4 paysage en 2 parties), depuis la fiche du contrat dès 1 000 TND d'avance (`queenpark.salles.avance_min_contrat`) | Fait |
| Modules du menu | Tous migrés : plus aucune page ni aucun lien ne renvoie vers l'ancienne application |

Les pré-réservations dont la date limite est passée sont clôturées par la commande
`queenpark:expirer-pre-reservations`, planifiée chaque nuit à 00h05 : il faut lancer
`php artisan schedule:run` chaque minute (Planificateur de tâches Windows ou cron).
Les pages concernées font aussi cette mise à jour à l'ouverture, et la salle est libérée
dès le lendemain de la date limite même si la commande n'a pas tourné.

Les photos des artistes et des chanteurs sont dans `public/uploads/artistes` (même dossier et mêmes noms
que l'ancienne application : copier `uploads/artistes` lors de la reprise des données). Idem pour les photos
du personnel : `public/uploads/serveurs`, et pour les photos de fin de soirée : `public/uploads/satisfaction`.
Les photos et vidéos envoyées par les clients sont privées : `storage/app/messages_clients` (copier l'ancien
dossier `uploads/messages_clients`, ou indiquer son chemin dans `QP_DOSSIER_MESSAGES_CLIENTS`).

Pour migrer un module :
1. Créer son composant Livewire.
2. Ajouter sa route dans `routes/web.php`.
3. Renseigner `route` dans `config/queenpark.php`.

Le menu, les permissions et le lien vers l'ancienne application suivent automatiquement.
