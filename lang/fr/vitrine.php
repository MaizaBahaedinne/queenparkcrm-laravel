<?php

// 🌐 Site vitrine — français. Les textes de « defauts » sont remplacés par ceux écrits dans l'administration (Site vitrine → Textes).
return [
    'langue' => 'Français',
    'titre_accueil' => 'Salle des fêtes et mariage à Mornag, Ben Arous',
    'meta_description' => 'Queen Park, salle des fêtes à Mornag (Ben Arous) : mariages, fiançailles et soirées jusqu\'à 500 invités. Demandez votre devis en ligne.',
    'alt_accueil' => 'Queen Park, salle des fêtes et de mariage à Mornag, Ben Arous',

    'menu' => [
        'accueil' => 'Accueil', 'salles' => 'Nos salles', 'services' => 'Services', 'avis' => 'Avis', 'galerie' => 'Galerie', 'faq' => 'Questions fréquentes',
        'disponibilite' => 'Disponibilité', 'devis' => 'Demander un devis', 'espace_maries' => 'Espace mariés', 'ouvrir_menu' => 'Ouvrir le menu',
        'artistes' => 'Artistes', 'prestations' => 'Prestations', 'apropos' => 'À propos', 'programmer' => 'Programmer mon mariage', 'troupe' => 'Troupe musicale', 'photographe' => 'Photographe', 'limousine' => 'Limousine',
    ],

    'accueil' => [
        'voir_salles' => 'Découvrir nos salles',
        'voir_galerie' => 'Voir la galerie photos', 'voir_photographe' => 'Découvrir le photographe', 'voir_limousine' => 'Découvrir la limousine',
        'verifier' => 'Vérifier une date',
        'chiffres' => ['salles' => 'salles de réception', 'invites' => "invités jusqu'à", 'avis' => 'satisfaction des mariés', 'evenements' => 'fêtes célébrées'],
        'salles_titre' => 'Nos salles',
        'salles_sous_titre' => 'Trois ambiances, un même soin du détail.',
        'services_titre' => 'Tout pour votre fête, au même endroit',
        'avis_titre' => 'Ils ont fêté chez nous',
        'galerie_titre' => 'En images',
        'cta_titre' => 'Votre date est-elle libre ?',
        'cta_texte' => 'Choisissez un jour : nous vous montrons tout de suite les salles disponibles.',
    ],

    'salles' => [
        'titre_page' => 'Salle :nom, salle des fêtes à Mornag',
        'titre' => 'Nos salles',
        'intro' => 'Chaque salle a son caractère. Toutes sont équipées pour accueillir votre fête du début à la fin.',
        'jusqu_a' => "Jusqu'à :n invités",
        'decouvrir' => 'Découvrir',
        'photos' => 'Photos',
        'disponibilite' => 'Vérifier la disponibilité',
        'devis' => 'Demander un devis pour cette salle',
        'autres' => 'Nos autres salles',
        'aucune_photo' => 'Les photos arrivent bientôt.',
    ],

    'services' => [
        'titre' => 'Nos services',
        'intro' => 'La salle, la musique, les photos et la voiture des mariés : une seule équipe pour tout organiser.',
        'troupe' => 'Troupe musicale', 'artistes' => 'Artistes & DJ', 'photographe' => 'Photographe', 'limousine' => 'Limousine',
        'chanteurs' => 'Nos chanteurs', 'nos_artistes' => 'Nos artistes',
        'musiciens' => 'De :min à :max musiciens',
        'voiture' => 'Notre voiture',
        'sur_devis' => 'Tarif sur devis',
    ],

    'avis' => [
        'titre' => 'Avis de nos mariés',
        'google' => 'Laissez-nous un avis sur Google',
        'intro' => 'Ce que nos mariés disent de leur soirée, juste après la fête.',
        'note_salle' => 'Salle', 'note_service' => 'Service',
        'moyenne' => 'Note moyenne',
        'sur' => ':n évaluations en fin de soirée',
        'aucun' => 'Les premiers avis arrivent bientôt.',
        'visages' => [1 => 'Très mauvais', 2 => 'Mauvais', 3 => 'Moyen', 4 => 'Bien', 5 => 'Excellent'],
        'defaut' => 'Une soirée inoubliable, merci à toute l’équipe !',
    ],

    'faq' => ['titre' => 'Questions fréquentes', 'intro' => 'Tout ce que les futurs mariés nous demandent avant de réserver.', 'vide' => 'Les questions fréquentes arrivent bientôt.', 'autre' => 'Une autre question ?', 'autre_texte' => 'Écrivez-nous sur WhatsApp : nous répondons rapidement.', 'devis' => 'Demander un devis'],

    'galerie' => ['titre' => 'Galerie', 'intro' => 'Quelques souvenirs de fêtes à Queen Park.', 'vide' => 'La galerie arrive bientôt.'],

    'dispo' => [
        'partiel' => 'Partiellement libre', 'choisir' => 'Choisissez une date ci-dessus pour voir les salles libres.',
        'titre' => 'Disponibilité des salles',
        'intro' => 'Choisissez une date : vous voyez tout de suite quelles salles sont libres. Pour réserver, envoyez-nous une demande de devis.',
        'date' => 'Date de votre fête',
        'verifier' => 'Vérifier',
        'libre' => 'Libre', 'prise' => 'Déjà réservée',
        'journee' => 'Journée (12h – 19h)', 'soiree' => 'Soirée (19h – minuit)',
        'resultat' => 'Le :date',
        'aucune' => 'Toutes nos salles sont déjà réservées ce jour-là. Essayez une autre date ou contactez-nous.',
        'reserver' => 'Demander un devis pour cette date',
        'passe' => 'Choisissez une date à partir d’aujourd’hui.',
        'trop_loin' => 'Nous prenons les réservations jusqu’à 3 ans à l’avance.',
        'note' => 'La disponibilité est indicative : la date n’est bloquée qu’à la signature du contrat.',
    ],

    'devis' => [
        'titre' => 'Demander un devis',
        'intro' => 'Laissez-nous vos coordonnées : notre équipe vous rappelle rapidement avec une proposition.',
        'nom' => 'Nom et prénom', 'telephone' => 'Téléphone', 'email' => 'E-mail (facultatif)', 'evenement' => "Type d'événement",
        'date' => 'Date souhaitée', 'salle' => 'Salle souhaitée', 'salle_indifferente' => 'Pas de préférence', 'invites' => "Nombre d'invités",
        'services' => 'Services qui vous intéressent', 'message' => 'Votre message (facultatif)',
        'envoyer' => 'Envoyer ma demande', 'envoi' => 'Envoi…',
        'merci_titre' => 'Merci, votre demande est bien reçue !',
        'merci_texte' => 'Notre équipe vous appelle très vite au :tel. Vous pouvez aussi nous écrire sur WhatsApp.',
        'nouvelle' => 'Envoyer une autre demande',
        'trop' => 'Vous avez déjà envoyé plusieurs demandes. Réessayez dans une heure ou appelez-nous.',
        'evenements' => ['mariage' => 'Mariage', 'fiancailles' => 'Fiançailles', 'henna' => 'Henné / Outia', 'anniversaire' => 'Anniversaire', 'entreprise' => 'Événement d’entreprise', 'autre' => 'Autre'],
        'confidentialite' => 'Vos coordonnées servent uniquement à vous recontacter pour cette demande.',
    ],

    'erreurs' => [
        'nom' => 'Indiquez votre nom.', 'telephone' => 'Indiquez un numéro de téléphone valide (au moins 8 chiffres).',
        'email' => 'Cette adresse e-mail n’est pas valide.', 'evenement' => 'Choisissez le type d’événement.',
        'date' => 'Choisissez une date à partir d’aujourd’hui.', 'invites' => 'Indiquez un nombre d’invités entre 1 et 5000.', 'message' => 'Votre message est trop long.',
    ],

    'contact' => [
        'ecrire' => 'Nous écrire',
        'actions' => 'Nous contacter', 'appeler' => 'Appeler', 'devis_court' => 'Devis',
        'titre' => 'Contact', 'adresse' => 'Adresse', 'telephone' => 'Téléphone', 'email' => 'E-mail', 'suivez' => 'Suivez-nous',
        'itineraire' => 'Itinéraire', 'whatsapp' => 'Écrire sur WhatsApp',
    ],

    'pied' => ['liens' => 'Navigation', 'droits' => 'Tous droits réservés.', 'apropos' => 'À propos'],

    'defauts' => [
        'accueil_titre' => 'Votre plus belle soirée commence ici',
        'accueil_sous_titre' => 'Salles des fêtes à Mornag : mariages, fiançailles et soirées, avec troupe, artistes, photographe et limousine.',
        'apropos_titre' => 'Queen Park',
        'apropos_texte' => "Depuis des années, Queen Park accueille les plus beaux jours des familles tunisiennes. Nos équipes s'occupent de tout : la salle, le service, la musique, les photos et la voiture des mariés, pour que vous n'ayez qu'à profiter.",
        'service_troupe' => 'Notre troupe et nos chanteurs animent votre soirée, de l’entrée des mariés jusqu’à la dernière danse.',
        'service_artistes' => 'DJ et artistes pour une ambiance à votre image : chaâbi, oriental, moderne…',
        'service_photographe' => 'Un photographe pour garder chaque instant : packs photo et vidéo.',
        'service_limousine' => 'Arrivez comme des rois : notre limousine vous conduit le jour J.',
        'devis_texte' => 'Une question sur une salle ou un service ? Écrivez-nous, nous vous répondons rapidement.',
    ],

    'luxe' => [
        'marquee' => ['Mariages', 'Fiançailles', 'Henné', 'Soirées', 'Réceptions', 'Dîners de gala'],
        'decouvrir' => 'Découvrir',
        'defiler' => 'Défiler',
        'programmer_surtitre' => 'Nouveau',
        'programmer_titre' => 'Imaginez votre mariage en 2 minutes',
        'programmer_texte' => 'Répondez à quelques questions : date, salle, moments, musique, photos… Un conseiller vous rappelle avec une proposition sur mesure.',
        'artistes_titre' => 'Les artistes qui font vibrer vos soirées',
        'espaces' => ['interieur' => 'Salle intérieure', 'plein_air' => 'Plein air', 'mixte' => 'Intérieur & plein air'],
    ],

    'demande' => [
        'titre' => 'Demander un devis',
        'sous_titre' => 'Réponse rapide, sans engagement.',
        'sujet' => 'Votre demande : :sujet',
        'message_aide' => 'Vos envies, vos questions…',
    ],

    'artistes' => [
        'titre' => 'Nos artistes',
        'intro' => 'Chanteurs, DJ et animateurs : découvrez-les en photos et en vidéos, et réservez celui qui fera danser vos invités.',
        'vide' => 'Nos artistes arrivent bientôt sur le site.',
        'photos' => 'Photos', 'videos' => 'Vidéos',
        'nb_photos' => '{1} :count photo|[2,*] :count photos', 'nb_videos' => '{1} :count vidéo|[2,*] :count vidéos',
        'lire' => 'Lire la vidéo', 'voir_sur' => 'Voir sur :reseau',
        'autres' => 'Nos autres artistes',
        'devis' => 'Réserver :nom pour votre fête',
        'decouvrir' => 'Photos et vidéos', 'tous' => 'Voir tous nos artistes',
    ],

    'prestations' => [
        'photographe' => [
            'titre' => 'Photographe & vidéo',
            'intro' => 'Chaque regard, chaque larme de joie, chaque éclat de rire : nous gardons pour vous les plus belles images de votre jour.',
            'packs' => 'Nos packs',
            'devis' => 'Réserver le photographe',
        ],
        'limousine' => [
            'titre' => 'Limousine des mariés',
            'intro' => 'Une arrivée inoubliable : notre limousine et son chauffeur vous conduisent avec élégance le jour J.',
            'voiture' => 'Notre voiture',
            'devis' => 'Réserver la limousine',
            'atouts' => ['Chauffeur professionnel', 'Décoration florale', 'Trajet sur mesure'],
        ],
        'en_images' => 'En images',
        'troupe_titre' => 'Troupe musicale',
    ],

    'apropos' => [
        'titre' => 'À propos de Queen Park',
        'intro' => 'Une maison de fête à Mornag, pensée pour que votre plus beau jour soit aussi le plus simple.',
        'histoire' => 'Notre histoire',
        'engagements_titre' => 'Nos engagements',
        'engagements' => [
            ['bi-gem', 'Tout au même endroit', 'La salle, le service, la musique, les photos et la limousine : un seul interlocuteur pour toute votre fête.'],
            ['bi-people', 'Une équipe à vos côtés', 'Du premier rendez-vous à la dernière danse, nos équipes vous accompagnent à chaque étape.'],
            ['bi-stars', 'Le soin du détail', 'Décoration, lumière, service à table : chaque détail est préparé pour que vos invités se sentent attendus.'],
            ['bi-shield-check', 'La sérénité le jour J', 'Un planning clair, un responsable présent toute la soirée : vous n’avez qu’à profiter.'],
        ],
        'lieu' => 'Nous rendre visite',
        'lieu_texte' => 'Venez visiter nos salles : prenez rendez-vous par téléphone ou sur WhatsApp.',
    ],

    'programmer' => [
        'courts' => ['quand' => 'Date', 'lieu' => 'Salle', 'moments' => 'Moments', 'invites' => 'Invités', 'animation' => 'Musique', 'extras' => 'Extras', 'coordonnees' => 'Contact'],
        'titre' => 'Programmer mon mariage chez Queen Park',
        'intro' => 'Quelques questions pour comprendre votre projet : un conseiller vous rappelle avec une proposition sur mesure.',
        'commencer' => 'Commencer', 'duree' => 'Environ 2 minutes · sans engagement',
        'etape' => 'Étape :n sur :total', 'precedent' => 'Retour', 'suivant' => 'Continuer', 'passer' => 'Passer cette question',
        'quand' => [
            'titre' => 'Quand rêvez-vous de vous marier ?',
            'date' => 'Une date précise', 'periode' => 'Une période', 'indecis' => 'Pas encore décidé',
            'date_texte' => 'Vous connaissez déjà le jour', 'periode_texte' => 'Un mois, une saison', 'indecis_texte' => 'On en parle ensemble',
            'mois' => 'Mois', 'annee' => 'Année',
            'libre' => 'Bonne nouvelle : au moins une salle est encore libre ce jour-là.',
            'complet' => 'Toutes nos salles sont déjà réservées ce jour-là : essayez une autre date ou choisissez une période.',
        ],
        'lieu' => [
            'titre' => 'Intérieur ou plein air ?',
            'interieur' => 'Salle intérieure', 'interieur_texte' => 'Lustres, lumière et confort en toute saison',
            'plein_air' => 'En plein air', 'plein_air_texte' => 'Sous les étoiles, au cœur des jardins',
            'indifferent' => 'Les deux me plaisent', 'indifferent_texte' => 'Conseillez-moi',
            'salle' => 'Une salle vous fait déjà rêver ?', 'salle_aucune' => 'Laissez-nous vous conseiller',
        ],
        'moments' => [
            'titre' => 'Quels moments voulez-vous vivre ?', 'aide' => 'Plusieurs choix possibles.',
            'contrat' => 'Table du contrat de mariage', 'contrat_texte' => 'La signature du contrat devant vos proches',
            'reception' => 'Réception', 'reception_texte' => 'L’accueil de vos invités',
            'diner' => 'Dîner', 'diner_texte' => 'Un repas servi à table',
            'soiree' => 'Soirée', 'soiree_texte' => 'La fête jusqu’au bout de la nuit',
        ],
        'invites' => ['titre' => 'Combien d’invités ?', 'aide' => 'Une estimation suffit.', 'unite' => 'invités'],
        'animation' => [
            'titre' => 'Quelle ambiance pour votre soirée ?',
            'troupe' => 'Troupe musicale', 'troupe_texte' => 'Musiciens et chanteurs en live',
            'artistes' => 'Artistes & DJ', 'artistes_aide' => 'Choisissez vos artistes préférés (facultatif).',
        ],
        'extras' => [
            'titre' => 'Les derniers détails',
            'photographe' => 'Photographe', 'photographe_texte' => 'Photos et vidéo de votre journée',
            'limousine' => 'Limousine', 'limousine_texte' => 'L’arrivée des mariés',
            'pack' => 'Pack photo souhaité', 'pack_conseil' => 'Conseillez-moi',
        ],
        'coordonnees' => ['titre' => 'Comment vous joindre ?', 'aide' => 'Un conseiller vous appelle pour finaliser votre devis.'],
        'recap' => [
            'titre' => 'Votre mariage en résumé', 'modifier' => 'Modifier', 'envoyer' => 'Envoyer mon projet',
            'date' => 'Date', 'lieu' => 'Lieu', 'salle' => 'Salle', 'moments' => 'Moments', 'invites' => 'Invités', 'animation' => 'Ambiance', 'extras' => 'Services',
            'aucun' => 'Rien pour l’instant', 'a_definir' => 'À définir ensemble',
        ],
        'merci' => [
            'titre' => 'Votre projet est entre de bonnes mains',
            'texte' => 'Un conseiller Queen Park vous appelle très vite au :tel pour vous proposer un devis sur mesure.',
            'recommencer' => 'Recommencer',
        ],
        'erreurs' => ['quand' => 'Choisissez une date ou une période.', 'moments' => 'Choisissez au moins un moment.', 'lieu' => 'Choisissez une option.'],
    ],
];
