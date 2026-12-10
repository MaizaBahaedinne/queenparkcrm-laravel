<?php

// 🌐 Site vitrine — français. Les textes de « defauts » sont remplacés par ceux écrits dans l'administration (Site vitrine → Textes).
return [
    'langue' => 'Français',
    'titre_accueil' => 'Salles des fêtes et de mariage à Mornag, Ben Arous',
    'meta_description' => 'Queen Park, salles des fêtes à Mornag (Ben Arous) : mariages, fiançailles et soirées. Troupe, artistes, photographe et limousine. Vérifiez la disponibilité et demandez votre devis.',

    'menu' => [
        'accueil' => 'Accueil', 'salles' => 'Nos salles', 'services' => 'Services', 'avis' => 'Avis', 'galerie' => 'Galerie', 'faq' => 'Questions fréquentes',
        'disponibilite' => 'Disponibilité', 'devis' => 'Demander un devis', 'espace_maries' => 'Espace mariés', 'ouvrir_menu' => 'Ouvrir le menu',
    ],

    'accueil' => [
        'voir_salles' => 'Découvrir nos salles',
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
        'sur' => ':n avis',
        'aucun' => 'Les premiers avis arrivent bientôt.',
        'visages' => [1 => 'Très mauvais', 2 => 'Mauvais', 3 => 'Moyen', 4 => 'Bien', 5 => 'Excellent'],
        'defaut' => 'Une soirée inoubliable, merci à toute l’équipe !',
    ],

    'faq' => ['titre' => 'Questions fréquentes', 'intro' => 'Tout ce que les futurs mariés nous demandent avant de réserver.', 'vide' => 'Les questions fréquentes arrivent bientôt.', 'autre' => 'Une autre question ?', 'autre_texte' => 'Écrivez-nous sur WhatsApp : nous répondons rapidement.', 'devis' => 'Demander un devis'],

    'galerie' => ['titre' => 'Galerie', 'intro' => 'Quelques souvenirs de fêtes à Queen Park.', 'vide' => 'La galerie arrive bientôt.'],

    'dispo' => [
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
];
