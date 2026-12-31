<?php

/*
| Réglages Queen Park.
|
| `modules` : le menu du personnel, dans l'ordre de l'ancienne application.
|   - permission : clé (ou liste de clés, une seule suffit) qui ouvre le module
|   - route      : route Laravel du module, ou null tant qu'il n'est pas encore migré
|   - ancien     : page équivalente dans l'ancienne application (lien affiché pendant la migration)
*/
return [

    // Adresse de l'ancienne application, utilisée pendant la migration (lien « ouvrir dans l'ancienne version »).
    'ancienne_app_url' => env('QP_ANCIENNE_APP_URL', 'http://localhost/queenparkcrm/queenparkcrm'),

    'devise' => 'TND',

    /*
    | Règles des contrats de salle (reprises de l'ancienne application, QA R19 : plus de valeurs dans le code).
    */
    'salles' => [
        'invites_max' => 500,
        'avance_min_contrat' => 1000,        // le contrat de location s'imprime à partir de cette avance (TND)
        'jours_delai_paiement' => 30,        // un contrat non soldé à J-30 est signalé dans le calendrier
        'secondes_doublon_paiement' => 60,   // même paiement renvoyé dans ce délai = refusé (QA R04)
        'secondes_doublon_contrat' => 120,   // même contrat renvoyé par la même personne = on ouvre celui déjà créé
        'secondes_verrou' => 15,             // attente max du verrou « une salle + une date » (partagé avec l'ancienne application)

        // Couleurs du calendrier, choisies par un mot du nom de la salle (premier trouvé).
        'couleurs' => [
            ['mots' => ['ellila', 'lella', 'ersi'], 'lettre' => 'E', 'fond' => '#fce7f3', 'bord' => '#ec4899', 'texte' => '#831843'],
            ['mots' => ['farhet', 'amor'], 'lettre' => 'F', 'fond' => '#fef3c7', 'bord' => '#f59e0b', 'texte' => '#78350f'],
            ['mots' => ['soltana', 'sultana'], 'lettre' => 'S', 'fond' => '#dcfce7', 'bord' => '#22c55e', 'texte' => '#14532d'],
        ],
        'couleur_defaut' => ['fond' => '#e0f2fe', 'bord' => '#0ea5e9', 'texte' => '#0c4a6e'],
    ],

    'types_evenement' => ['Mariage', 'Outiya', 'Henna', 'Fiançailles', 'Réception', 'Événement'],

    'options_salle' => ['Cuisine', 'Table Contrat de Mariage', 'Hommes / Femmes séparés'],

    'sources_client' => [
        'Réseaux sociaux',
        "Par des amis ou connaissance de l'équipe",
        "Lors d'un événement",
        'Passager',
        "Quelqu'un nous a recommandé",
    ],

    'wilayas' => [
        'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine', 'Kébili',
        'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana',
        'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan',
    ],

    // Recherche d'un client par numéro d'identité (QA R05) : limitée et notée dans `cin_recherches`.
    'cin' => ['max_recherches' => 30, 'fenetre_secondes' => 600],

    // Motifs d'annulation (FR — AR), comme l'ancienne application. « Autre » = texte libre.
    'motifs_annulation' => [
        'salle' => [
            'Changement de date — تغيير التاريخ',
            "Report de l'événement — تأجيل الحفل",
            'Problème financier — مشكل مادي',
            'Décès dans la famille — وفاة في العائلة',
            'Problème de santé — مشكل صحي',
            'Rupture des fiançailles — فسخ الخطوبة',
            "Choix d'une autre salle — اختيار قاعة أخرى",
            "Voyage à l'étranger — سفر للخارج",
            'Non-paiement dans les délais — عدم الخلاص في الآجال',
            'Erreur de réservation — خطأ في الحجز',
        ],
        'troupe' => [
            'Annulation du contrat de la salle — إلغاء عقد القاعة',
            'Changement de date — تغيير التاريخ',
            "Report de l'événement — تأجيل الحفل",
            "Choix d'une autre troupe — اختيار فرقة أخرى",
            'Changement de formule (musiciens) — تغيير عدد العازفين',
            'Troupe indisponible à cette date — الفرقة غير متوفرة في هذا التاريخ',
            'Problème financier — مشكل مادي',
            'Décès dans la famille — وفاة في العائلة',
            'Problème de santé — مشكل صحي',
            'Rupture des fiançailles — فسخ الخطوبة',
            'Non-paiement dans les délais — عدم الخلاص في الآجال',
            'Erreur de réservation — خطأ في الحجز',
        ],
    ],

    'limousine' => [
        'voiture' => 'Porsche Cayenne Limousine',
        // Une seule voiture : deux courses le même jour doivent être espacées d'au moins 2 heures.
        'ecart_minutes' => 120,
        'secondes_verrou' => 15,
        // Lien de Queen Park : arrivée quand la fête est dans une de nos salles.
        'lien_queen_park' => 'https://www.google.com/maps/place/Queen+Park+Tunisie/@36.7057573,10.2694948,19z/data=!3m1!4b1!4m6!3m5!1s0x12fd49df504cd76f:0xd6efaaa4983278ad!8m2!3d36.7057562!4d10.2701385!16s%2Fg%2F11g22zxrmc',
        // Calcul de l'itinéraire : la voiture part de Queen Park et y revient (trajets comptés, jamais affichés au client).
        'itineraire' => [
            'queen_park' => '36.705756,10.270139',
            'arret_minutes' => 30, // temps prévu à chaque point d'arrêt
            // Distance et durée par la route (OSRM). Vide : estimation à vol d'oiseau × détour, à la vitesse moyenne.
            'osrm_url' => env('QP_OSRM_URL', 'https://router.project-osrm.org'),
            // Position d'une ville sans point sur la carte (Nominatim / OpenStreetMap). Vide : centre du gouvernorat.
            'geocodage_url' => env('QP_GEOCODAGE_URL', 'https://nominatim.openstreetmap.org'),
            'facteur_detour' => 1.35,
            'vitesse_kmh' => 55,
        ],
        // 🛰 Suivi en direct par le boîtier GPS (plateforme GPS-tunisie / winnou.tn) : lien de partage de la voiture.
        // QP_GPS_PARTAGE = le lien « Desktop access » (…index.php?su=…) ou seulement le code « su ». Vide : pas de suivi.
        'gps' => [
            'url' => env('QP_GPS_URL', 'https://www.winnou.tn'),
            'partage' => env('QP_GPS_PARTAGE'),
            'secondes' => 15,          // rafraîchissement de la carte et lecture du boîtier
            'rayon_arrivee_m' => 250,   // à moins de 250 m d'un point : point atteint
            'hors_ligne_minutes' => 10, // pas de nouvelle position depuis 10 min : boîtier hors ligne / moteur coupé
            'avant_minutes' => 90,      // suivi à partir de 1 h 30 avant le départ
            'apres_minutes' => 120,     // … jusqu'à 2 h après la fin prévue
        ],
        // Types de lieux du trajet
        'types_lieux' => [
            'maison_marie' => 'Maison du marié',
            'maison_mariee' => 'Maison de la mariée',
            'coiffeur' => 'Coiffeur / Coiffeuse',
            'shooting' => 'Point shooting',
            'hotel' => "Hôtel / Maison d'hôte",
            'salle' => 'Salle des fêtes',
            'hammam' => 'Hammam',
            'autre' => 'Autre lieu',
        ],
        // Import des lieux depuis l'annuaire mariage.com.tn (php artisan queenpark:importer-lieux)
        'import_lieux_url' => env('QP_IMPORT_LIEUX_URL', 'https://api.mariage.com.tn'),
        // Adresses privées des clients : jamais gardées dans la base des lieux (seulement sur leur réservation)
        'types_lieux_prives' => ['maison_marie', 'maison_mariee'],
        'categories_depenses' => [
            'Essence' => ['Essence', 'وقود / بنزين', 'bi-fuel-pump'],
            'Chauffeur' => ['Chauffeur', 'أجرة السائق', 'bi-person-badge'],
            'Voiture' => ['Voiture (lavage, entretien, huile)', 'غسيل / صيانة / زيت', 'bi-tools'],
            'Autre' => ['Autre', 'مصاريف أخرى', 'bi-box'],
        ],
    ],

    // Types de compte / métiers : la même liste pour « Comptes & accès » (type de compte) et « Personnel »
    // (il fait quoi ?). propre_espace : le compte a son propre écran, sans pages à cocher.
    // defaut : pages cochées toutes seules quand on choisit ce type.
    // Types de compte. « defaut » : pages cochées à la création (« toutes_sauf_comptes » = toutes sauf Comptes & accès).
    // « toutes_pages » : voit tout, les cases sont ignorées ; « reserve_super_admin » : seul un super admin crée,
    // modifie ou supprime ces comptes ; « lecture_seule » : ne peut rien modifier (aucun type pour l'instant) ; « propre_espace » : a son écran,
    // les pages cochées s'y ajoutent.
    'types_comptes' => [
        'super_admin' => ['label' => 'Super admin', 'icone' => 'bi-shield-fill-check', 'couleur' => '#b91c1c', 'defaut' => [], 'propre_espace' => false, 'toutes_pages' => true, 'reserve_super_admin' => true],
        'pdg' => ['label' => 'PDG', 'icone' => 'bi-gem', 'couleur' => '#7f1d1d', 'defaut' => 'toutes_sauf_comptes', 'propre_espace' => false],
        'dg' => ['label' => 'DG (directeur général)', 'icone' => 'bi-award-fill', 'couleur' => '#1e3a8a', 'defaut' => 'toutes_sauf_comptes', 'propre_espace' => false],
        'admin' => ['label' => 'Administration', 'icone' => 'bi-person-workspace', 'couleur' => '#4b1f5c', 'defaut' => ['dashboard', 'salle'], 'propre_espace' => false],
        'directeur' => ['label' => 'Directeur', 'icone' => 'bi-briefcase-fill', 'couleur' => '#0f766e', 'defaut' => 'toutes_sauf_comptes', 'propre_espace' => false],
        // Manager : un métier parmi d'autres (n'importe quelle fiche peut être « Son manager »), pages à cocher comme l'administration.
        'manager' => ['label' => 'Manager', 'icone' => 'bi-diagram-3-fill', 'couleur' => '#7c3aed', 'defaut' => ['dashboard', 'salle', 'pre_reservation', 'service', 'satisfaction'], 'propre_espace' => false],
        'serveur' => ['label' => 'Serveur', 'icone' => 'bi-person-badge', 'couleur' => '#198754', 'defaut' => [], 'propre_espace' => true],
        'femme_menage' => ['label' => 'Femme de ménage', 'icone' => 'bi-stars', 'couleur' => '#0891b2', 'defaut' => [], 'propre_espace' => true],
        'securite' => ['label' => 'Sécurité', 'icone' => 'bi-shield-check', 'couleur' => '#495057', 'defaut' => [], 'propre_espace' => true],
        'maintenance' => ['label' => 'Maintenance', 'icone' => 'bi-tools', 'couleur' => '#b45309', 'defaut' => [], 'propre_espace' => true],
        'animation' => ['label' => 'Animation soirée', 'icone' => 'bi-balloon-heart-fill', 'couleur' => '#db2777', 'defaut' => [], 'propre_espace' => true],
        'troupe' => ['label' => 'Troupe', 'icone' => 'bi-music-note-beamed', 'couleur' => '#dc3545', 'defaut' => ['troupe'], 'propre_espace' => false, 'partenaire' => true],
        'photographe' => ['label' => 'Photographe', 'icone' => 'bi-camera-fill', 'couleur' => '#6c757d', 'defaut' => ['photographe'], 'propre_espace' => false, 'partenaire' => true],
        'prestation' => ['label' => 'Prestation', 'icone' => 'bi-mic-fill', 'couleur' => '#fd7e14', 'defaut' => ['prestation'], 'propre_espace' => false, 'partenaire' => true],
        'limousine' => ['label' => 'Voiture', 'icone' => 'bi-car-front-fill', 'couleur' => '#6610f2', 'defaut' => ['limousine', 'caisse_limousine'], 'propre_espace' => false, 'partenaire' => true],
    ],

    // Équipe de service d'une soirée (fenêtre « Équipe de service » de la fiche contrat), dans cet ordre.
    'equipe_service' => ['serveur', 'femme_menage', 'securite', 'maintenance', 'animation'],

    // Masrouf serveurs (total payé à l'équipe de serveurs) par événement de salle, en TND (statistiques) :
    // journée (début à partir de 12h et fin avant 20h) en priorité, sinon soirée avec ou sans cuisine.
    'masrouf' => ['cuisine' => 450, 'sans_cuisine' => 325, 'journee' => 235],

    // Services liés « simples » : troupe, artiste (prestation), photographe. Même fonctionnement :
    // client externe ou contrat de salle, détails dans options_choisies (JSON), paiements, annulation.
    'services_lies' => [
        'troupe' => [
            'label' => 'Troupe', 'titre' => 'Troupe musicale', 'icone' => 'bi-music-note-beamed', 'nom_troupe' => 'Troupe Lahmedi',
            'heures' => 'debut_fin', 'plusieurs_par_contrat' => false, 'couleur' => ['fond' => '#fdf2f8', 'bord' => '#ec4899', 'texte' => '#831843'],
            'musiciens_min' => 6, 'musiciens_max' => 12,
        ],
        'prestation' => [
            'label' => 'Artiste', 'titre' => 'Prestation d\'artiste', 'icone' => 'bi-mic-fill',
            'heures' => 'debut', 'plusieurs_par_contrat' => true, 'couleur' => ['fond' => '#fef3c7', 'bord' => '#f59e0b', 'texte' => '#78350f'],
        ],
        'photographe' => [
            'label' => 'Photographe', 'titre' => 'Photographe', 'icone' => 'bi-camera-fill',
            'heures' => 'aucune', 'plusieurs_par_contrat' => false, 'couleur' => ['fond' => '#e2e8f0', 'bord' => '#64748b', 'texte' => '#1e293b'],
        ],
    ],

    // En-tête des documents imprimés (feuille d'annulation…)
    'societe' => [
        'nom' => 'Ste Queen Park',
        'adresse' => 'MC34 Route Mornag, Boujardga, Ben Arous 2090',
        'telephones' => ['+216 54 419 959', '+216 79 352 153'],
        'email' => 'info.queenpark@gmail.com',
        'ville_signature' => 'Mornag',
        // Matricule fiscal imprimé sur les devis et factures (laissé vide tant qu'il n'est pas renseigné)
        'matricule_fiscal' => env('QP_MATRICULE_FISCAL'),
        // Les prix sont TTC : taux de TVA compris dedans (devis et factures affichent aussi le hors taxe)
        'taux_tva' => (float) env('QP_TAUX_TVA', 19),
        // Carte « Contactez Queen Park » de l'espace client
        'whatsapp' => '21654419959',
        'facebook' => 'https://www.facebook.com/QueenParkTunisie',
        'instagram' => 'https://www.instagram.com/queenparktunisie/',
        'tiktok' => 'https://www.tiktok.com/@queenparktunisie?lang=fr',
        // Montrés dans le pied du site dès qu'ils sont renseignés
        'youtube' => env('QP_YOUTUBE'),
        'linkedin' => env('QP_LINKEDIN'),
    ],

    // 🌐 Site vitrine public. Sans domaine (en local), il est servi à la racine ; avec VITRINE_DOMAINE=www.queenpark.tn,
    // il occupe tout ce sous-domaine (le personnel garde son propre sous-domaine).
    'vitrine' => [
        'domaine' => env('VITRINE_DOMAINE'),
        'demandes_par_heure' => 5, // demandes de devis acceptées par adresse IP et par heure
        'carte' => 'https://www.google.com/maps?q=Queen+Park+Tunisie,+Mornag&output=embed',
        // Préprod : VITRINE_NOINDEX=true ferme le site aux moteurs (robots.txt « Disallow: / » et balise noindex).
        'noindex' => (bool) env('VITRINE_NOINDEX', false),
        // Référencement (SEO / moteurs IA) : position exacte, fiche Google Maps, adresse découpée pour schema.org.
        'geo' => ['lat' => 36.7057562, 'lng' => 10.2701385],
        'fiche_maps' => 'https://www.google.com/maps/place/Queen+Park+Tunisie/@36.7057573,10.2694948,19z',
        'adresse' => ['rue' => 'MC34 Route Mornag, Boujardga', 'ville' => 'Mornag', 'region' => 'Ben Arous', 'code_postal' => '2090', 'pays' => 'TN'],
    ],

    // 🎯 CRM : statuts d'un prospect (dans l'ordre du parcours) et types d'échanges
    'crm' => [
        'statuts' => [
            'nouveau' => ['label' => 'Nouveau', 'icone' => 'bi-stars', 'classes' => 'bg-sky-100 text-sky-800'],
            'contacte' => ['label' => 'Contacté', 'icone' => 'bi-telephone', 'classes' => 'bg-indigo-100 text-indigo-800'],
            'visite' => ['label' => 'Visite prévue', 'icone' => 'bi-geo-alt', 'classes' => 'bg-amber-100 text-amber-800'],
            'devis' => ['label' => 'Devis envoyé', 'icone' => 'bi-file-earmark-text', 'classes' => 'bg-purple-100 text-purple-800'],
            'gagne' => ['label' => 'Gagné', 'icone' => 'bi-trophy', 'classes' => 'bg-emerald-100 text-emerald-800'],
            'perdu' => ['label' => 'Perdu', 'icone' => 'bi-x-circle', 'classes' => 'bg-gray-200 text-gray-700'],
        ],
        'echanges' => [
            'appel' => ['label' => 'Appel', 'icone' => 'bi-telephone-fill'],
            'whatsapp' => ['label' => 'WhatsApp', 'icone' => 'bi-whatsapp'],
            'visite' => ['label' => 'Visite', 'icone' => 'bi-geo-alt-fill'],
            'email' => ['label' => 'E-mail', 'icone' => 'bi-envelope-fill'],
            'note' => ['label' => 'Note', 'icone' => 'bi-journal-text'],
            'statut' => ['label' => 'Statut', 'icone' => 'bi-arrow-right-circle'],
        ],
        // Contacté : la personne a-t-elle répondu ?
        'resultats_contact' => ['repondu' => 'Joignable', 'injoignable' => 'Non joignable'],
        // Devis envoyé : par quel canal
        'canaux_devis' => ['email' => 'Par e-mail', 'telephone' => 'Par téléphone', 'message' => 'Par message'],
        // Types de compte qui désignent l'agent en charge d'un prospect (la direction)
        'direction' => ['super_admin', 'pdg', 'dg', 'directeur'],
        'motifs_perte' => ['Prix trop élevé', 'Date déjà prise', 'A choisi une autre salle', 'Projet annulé ou reporté', 'Ne répond plus', 'Autre'],
        'jours_relance' => 2, // relance proposée par défaut après un échange
    ],

    // Menu du personnel : un lien par page. « route » null = pas encore développé (« bientôt »).
    // « parametres » : paramètres de l'adresse ; « roles » : réservé à ces types de compte.
    'modules' => [
        'dashboard' => ['label' => 'Tableau de bord', 'icone' => 'bi-grid-1x2-fill', 'permission' => 'dashboard', 'route' => 'tableau-de-bord', 'ancien' => 'index.php?page=dashboard'],
        // CRM
        'prospects' => ['label' => 'Prospects', 'icone' => 'bi-person-plus-fill', 'permission' => 'crm', 'route' => 'crm.prospects', 'ancien' => null],
        'clients' => ['label' => 'Clients', 'icone' => 'bi-people-fill', 'permission' => 'crm', 'route' => 'crm.clients'],
        'pre_reservations' => ['label' => 'Pré-réservations (devis)', 'icone' => 'bi-hourglass-split', 'permission' => 'pre_reservation', 'route' => 'pre-reservations', 'ancien' => 'index.php?page=pre_reservations'],
        // Réservation
        'salles' => ['label' => 'Salles', 'icone' => 'bi-building', 'permission' => 'salle', 'route' => 'salles', 'ancien' => 'index.php?page=salles'],
        'limousine' => ['label' => 'Limousine', 'icone' => 'bi-car-front-fill', 'permission' => 'limousine', 'route' => 'limousine', 'ancien' => 'index.php?page=limousine'],
        'troupe' => ['label' => 'Troupe', 'icone' => 'bi-music-note-beamed', 'permission' => 'troupe', 'route' => 'troupe', 'ancien' => 'index.php?page=troupe'],
        'prestation' => ['label' => 'Prestation', 'icone' => 'bi-mic-fill', 'permission' => 'prestation', 'route' => 'prestation', 'ancien' => 'index.php?page=prestation'],
        'photographe' => ['label' => 'Photographe', 'icone' => 'bi-camera-fill', 'permission' => 'photographe', 'route' => 'photographe', 'ancien' => 'index.php?page=photographe'],
        'lieux' => ['label' => 'Lieux', 'icone' => 'bi-pin-map-fill', 'permission' => 'lieux', 'route' => 'lieux'],
        'gestion_salles' => ['label' => 'Gestion des salles', 'icone' => 'bi-building-gear', 'permission' => 'gestion_salles', 'route' => 'salles.gestion'],
        'annulations' => ['label' => 'Annulations', 'icone' => 'bi-x-octagon', 'permission' => 'annulation', 'route' => 'annulations', 'ancien' => 'index.php?page=annulations'],
        'disponibilite' => ['label' => 'Disponibilité', 'icone' => 'bi-calendar-check', 'permission' => ['salle', 'limousine', 'troupe', 'prestation', 'photographe'], 'route' => 'disponibilite', 'ancien' => 'disponibilite.php', 'sans_partenaire' => true],
        // Finance
        'revenus' => ['label' => 'Revenus', 'icone' => 'bi-cash-stack', 'permission' => 'revenu', 'route' => 'revenus', 'ancien' => 'index.php?page=revenus'],
        'caisse_limousine' => ['label' => 'Caisse limousine', 'icone' => 'bi-wallet2', 'permission' => 'caisse_limousine', 'route' => 'limousine.caisse', 'ancien' => 'index.php?page=caisse_limousine'],
        'artistes' => ['label' => 'Tarifs & artistes', 'icone' => 'bi-tags-fill', 'permission' => 'artiste', 'route' => 'tarifs', 'ancien' => 'index.php?page=artistes'],
        // Statistique
        'statistiques' => ['label' => 'Statistiques des services', 'icone' => 'bi-bar-chart-fill', 'permission' => 'statistiques', 'route' => 'statistiques', 'ancien' => 'statistiques_services.php'],
        'usage_espace_client' => ['label' => "Usage de l'espace client", 'icone' => 'bi-phone-fill', 'permission' => 'statistiques', 'route' => 'statistiques.espace-client'],
        'satisfaction' => ['label' => 'Satisfaction', 'icone' => 'bi-star-fill', 'permission' => 'satisfaction', 'route' => 'satisfaction', 'ancien' => 'index.php?page=satisfaction'],
        // Communication
        'messages' => ['label' => 'Messages clients', 'icone' => 'bi-chat-heart', 'permission' => 'messages', 'route' => 'messages', 'ancien' => 'messages_clients.php'],
        'sav' => ['label' => 'Service après-vente', 'icone' => 'bi-life-preserver', 'permission' => 'messages', 'route' => 'sav'],
        'whatsapp' => ['label' => 'WhatsApp', 'icone' => 'bi-whatsapp', 'permission' => 'whatsapp', 'route' => 'whatsapp', 'ancien' => 'whatsapp.php'],
        'sms' => ['label' => 'SMS', 'icone' => 'bi-chat-left-text-fill', 'permission' => 'whatsapp', 'route' => 'sms', 'ancien' => 'sms.php'],
        'reseaux_sociaux' => ['label' => 'Facebook & Instagram', 'icone' => 'bi-messenger', 'permission' => 'whatsapp', 'route' => 'meta.conversations'],
        'emails' => ['label' => 'E-mails', 'icone' => 'bi-envelope-fill', 'permission' => 'email', 'route' => 'emails'],
        'grille_tarifaire' => ['label' => 'Grille tarifaire', 'icone' => 'bi-cash-stack', 'permission' => ['salle', 'grille_tarifaire'], 'route' => 'tarifs.grille'],
        'modeles_messages' => ['label' => 'Modèles de messages', 'icone' => 'bi-pencil-square', 'permission' => ['whatsapp', 'email'], 'route' => 'modeles'],
        'site_vitrine' => ['label' => 'Site vitrine', 'icone' => 'bi-globe2', 'permission' => 'vitrine', 'route' => 'site-vitrine'],
        // Ressources humaines
        'equipe' => ['label' => 'Équipe', 'icone' => 'bi-people-fill', 'permission' => 'service', 'route' => 'equipe', 'parametres' => ['vue' => 'personnel'], 'ancien' => 'index.php?page=equipe'],
        'comptabilite' => ['label' => 'Salaires', 'icone' => 'bi-wallet-fill', 'permission' => 'comptabilite', 'route' => 'salaires', 'ancien' => 'index.php?page=comptabilite'],
        // Administration
        'comptes' => ['label' => 'Comptes & accès', 'icone' => 'bi-shield-lock-fill', 'permission' => 'utilisateur', 'roles' => ['admin', 'super_admin'], 'route' => 'equipe', 'parametres' => ['vue' => 'acces'], 'ancien' => 'index.php?page=utilisateurs'],
        'connexion_whatsapp' => ['label' => 'Connexion WhatsApp', 'icone' => 'bi-qr-code', 'permission' => 'whatsapp', 'roles' => ['admin', 'super_admin'], 'route' => 'whatsapp.connexion', 'ancien' => 'whatsapp_connexion.php'],
        'connexion_sms' => ['label' => 'Connexion SMS', 'icone' => 'bi-phone-vibrate', 'permission' => 'whatsapp', 'roles' => ['admin', 'super_admin'], 'route' => 'sms.connexion', 'ancien' => 'sms_connexion.php'],
        'connexion_meta' => ['label' => 'Connexion Facebook & Instagram', 'icone' => 'bi-facebook', 'permission' => 'whatsapp', 'roles' => ['admin', 'super_admin'], 'route' => 'meta.connexion'],
        'connexion_email' => ['label' => 'Connexion e-mail', 'icone' => 'bi-envelope-at-fill', 'permission' => 'email', 'roles' => ['admin', 'super_admin'], 'route' => 'emails.connexion'],
        'impression' => ['label' => 'Impression automatique', 'icone' => 'bi-printer-fill', 'permission' => 'utilisateur', 'roles' => ['admin', 'super_admin'], 'route' => 'impression'],
    ],

    // Groupes du menu (sous-menus), dans l'ordre. Les modules hors groupe (tableau de bord) restent en haut.
    'menu' => [
        'reservation' => ['label' => 'Réservation', 'icone' => 'bi-calendar-heart', 'modules' => ['disponibilite', 'salles', 'limousine', 'troupe', 'prestation', 'photographe', 'annulations']],
        'crm' => ['label' => 'CRM', 'icone' => 'bi-bullseye', 'modules' => ['prospects', 'clients', 'pre_reservations']],
        'finance' => ['label' => 'Finance', 'icone' => 'bi-cash-coin', 'modules' => ['revenus', 'caisse_limousine', 'artistes', 'grille_tarifaire']],
        'statistique' => ['label' => 'Statistique', 'icone' => 'bi-graph-up-arrow', 'modules' => ['statistiques', 'usage_espace_client', 'satisfaction']],
        'communication' => ['label' => 'Communication', 'icone' => 'bi-chat-dots-fill', 'modules' => ['messages', 'sav', 'whatsapp', 'sms', 'reseaux_sociaux', 'emails', 'modeles_messages', 'site_vitrine']],
        'rh' => ['label' => 'Ressources humaines', 'icone' => 'bi-person-badge-fill', 'modules' => ['equipe', 'comptabilite']],
        'administration' => ['label' => 'Administration', 'icone' => 'bi-gear-fill', 'modules' => ['comptes', 'lieux', 'gestion_salles', 'connexion_whatsapp', 'connexion_sms', 'connexion_meta', 'connexion_email', 'impression']],
    ],

    // 🔒 PC : écran verrouillé après « inactivite » secondes sans souris ni clavier ; sans mot de passe dans « delai » secondes, déconnexion.
    // Téléphones et tablettes : jamais verrouillés (la connexion reste ouverte).
    'verrou' => [
        'inactivite' => (int) env('QP_VERROU_INACTIVITE', 120),
        'delai' => (int) env('QP_VERROU_DELAI', 60),
        'essais' => 5,
    ],

    // 📱 Notifications push (Web Push) : clés VAPID créées par « php artisan queenpark:cles-push » (écrites dans .env).
    'push' => [
        'publique' => env('QP_PUSH_PUBLIQUE'),
        'privee' => env('QP_PUSH_PRIVEE'),
        'sujet' => env('QP_PUSH_SUJET', env('APP_URL', 'https://queenpark.tn')),
    ],

];
