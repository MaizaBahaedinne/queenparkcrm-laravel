<?php

// 🌐 Showcase website — English
return [
    'langue' => 'English',
    'titre_accueil' => 'Wedding & event venue in Mornag, Ben Arous',
    'meta_description' => 'Queen Park, wedding venue in Mornag (Ben Arous, Tunisia): weddings, engagements and parties for up to 500 guests. Request a quote online.',
    'alt_accueil' => 'Queen Park, wedding venue in Mornag, Ben Arous',

    'menu' => [
        'accueil' => 'Home', 'salles' => 'Our venues', 'services' => 'Services', 'avis' => 'Reviews', 'galerie' => 'Gallery', 'faq' => 'FAQ',
        'disponibilite' => 'Availability', 'devis' => 'Request a quote', 'espace_maries' => 'Couples area', 'ouvrir_menu' => 'Open menu',
        'artistes' => 'Artists', 'prestations' => 'Services', 'apropos' => 'About us', 'programmer' => 'Plan my wedding', 'troupe' => 'Live band', 'photographe' => 'Photographer', 'limousine' => 'Limousine',
    ],

    'accueil' => [
        'voir_salles' => 'Discover our venues',
        'voir_galerie' => 'See the photo gallery', 'voir_photographe' => 'Discover the photographer', 'voir_limousine' => 'Discover the limousine',
        'verifier' => 'Check a date',
        'chiffres' => ['salles' => 'reception halls', 'invites' => 'guests up to', 'avis' => 'happy couples', 'evenements' => 'celebrations'],
        'salles_titre' => 'Our venues',
        'salles_sous_titre' => 'Three atmospheres, the same attention to detail.',
        'services_titre' => 'Everything for your celebration, in one place',
        'avis_titre' => 'They celebrated with us',
        'galerie_titre' => 'In pictures',
        'cta_titre' => 'Is your date available?',
        'cta_texte' => 'Pick a day and we instantly show you the available venues.',
    ],

    'salles' => [
        'titre_page' => ':nom venue, wedding hall in Mornag',
        'titre' => 'Our venues',
        'intro' => 'Each venue has its own character, and all are equipped to host your celebration from start to finish.',
        'jusqu_a' => 'Up to :n guests',
        'decouvrir' => 'Discover',
        'photos' => 'Photos',
        'disponibilite' => 'Check availability',
        'devis' => 'Request a quote for this venue',
        'autres' => 'Our other venues',
        'aucune_photo' => 'Photos coming soon.',
    ],

    'services' => [
        'titre' => 'Our services',
        'intro' => 'The venue, the music, the photos and the wedding car: one team takes care of everything.',
        'troupe' => 'Live band', 'artistes' => 'Artists & DJs', 'photographe' => 'Photographer', 'limousine' => 'Limousine',
        'chanteurs' => 'Our singers', 'nos_artistes' => 'Our artists',
        'musiciens' => 'From :min to :max musicians',
        'voiture' => 'Our car',
        'sur_devis' => 'Price on request',
    ],

    'avis' => [
        'titre' => 'Reviews from our couples',
        'google' => 'Leave us a Google review',
        'intro' => 'What our couples say about their evening, right after the party.',
        'note_salle' => 'Venue', 'note_service' => 'Service',
        'moyenne' => 'Average rating',
        'sur' => ':n end-of-evening ratings',
        'aucun' => 'The first reviews are coming soon.',
        'visages' => [1 => 'Very poor', 2 => 'Poor', 3 => 'Average', 4 => 'Good', 5 => 'Excellent'],
        'defaut' => 'An unforgettable evening, thank you to the whole team!',
    ],

    'faq' => ['titre' => 'Frequently asked questions', 'intro' => 'Everything couples ask us before booking.', 'vide' => 'Frequently asked questions are coming soon.', 'autre' => 'Another question?', 'autre_texte' => 'Message us on WhatsApp: we reply quickly.', 'devis' => 'Request a quote'],

    'galerie' => ['titre' => 'Gallery', 'intro' => 'A few memories of celebrations at Queen Park.', 'vide' => 'The gallery is coming soon.'],

    'dispo' => [
        'partiel' => 'Partly available', 'choisir' => 'Pick a date above to see which venues are available.',
        'titre' => 'Venue availability',
        'intro' => 'Pick a date and instantly see which venues are free. To book, send us a quote request.',
        'date' => 'Date of your event',
        'verifier' => 'Check',
        'libre' => 'Available', 'prise' => 'Already booked',
        'journee' => 'Daytime (12pm – 7pm)', 'soiree' => 'Evening (7pm – midnight)',
        'resultat' => 'On :date',
        'aucune' => 'All our venues are already booked that day. Try another date or contact us.',
        'reserver' => 'Request a quote for this date',
        'passe' => 'Please choose a date from today onwards.',
        'trop_loin' => 'We take bookings up to 3 years in advance.',
        'note' => 'Availability is indicative: the date is only secured when the contract is signed.',
    ],

    'devis' => [
        'titre' => 'Request a quote',
        'intro' => 'Leave us your details and our team will call you back quickly with an offer.',
        'nom' => 'Full name', 'telephone' => 'Phone', 'email' => 'E-mail (optional)', 'evenement' => 'Type of event',
        'date' => 'Preferred date', 'salle' => 'Preferred venue', 'salle_indifferente' => 'No preference', 'invites' => 'Number of guests',
        'services' => 'Services you are interested in', 'message' => 'Your message (optional)',
        'envoyer' => 'Send my request', 'envoi' => 'Sending…',
        'merci_titre' => 'Thank you, we received your request!',
        'merci_texte' => 'Our team will call you very soon at :tel. You can also message us on WhatsApp.',
        'nouvelle' => 'Send another request',
        'trop' => 'You have already sent several requests. Please try again in an hour or call us.',
        'evenements' => ['mariage' => 'Wedding', 'fiancailles' => 'Engagement', 'henna' => 'Henna night', 'anniversaire' => 'Birthday', 'entreprise' => 'Corporate event', 'autre' => 'Other'],
        'confidentialite' => 'Your details are only used to contact you about this request.',
    ],

    'erreurs' => [
        'nom' => 'Please enter your name.', 'telephone' => 'Please enter a valid phone number (at least 8 digits).',
        'email' => 'This e-mail address is not valid.', 'evenement' => 'Please choose the type of event.',
        'date' => 'Please choose a date from today onwards.', 'invites' => 'Please enter between 1 and 5000 guests.', 'message' => 'Your message is too long.',
    ],

    'contact' => [
        'ecrire' => 'Email us',
        'actions' => 'Contact us', 'appeler' => 'Call', 'devis_court' => 'Quote',
        'titre' => 'Contact', 'adresse' => 'Address', 'telephone' => 'Phone', 'email' => 'E-mail', 'suivez' => 'Follow us',
        'itineraire' => 'Directions', 'whatsapp' => 'Message us on WhatsApp',
    ],

    'pied' => ['liens' => 'Links', 'droits' => 'All rights reserved.', 'apropos' => 'About'],

    'defauts' => [
        'accueil_titre' => 'Your most beautiful evening starts here',
        'accueil_sous_titre' => 'Wedding venues in Mornag, Tunisia: weddings, engagements and parties, with live band, artists, photographer and limousine.',
        'apropos_titre' => 'Queen Park',
        'apropos_texte' => 'For years, Queen Park has hosted the most beautiful days of Tunisian families. Our team takes care of everything: the venue, the service, the music, the photos and the wedding car, so all you have to do is enjoy.',
        'service_troupe' => 'Our band and singers bring your evening to life, from the couple’s entrance to the last dance.',
        'service_artistes' => 'DJs and artists for an atmosphere that suits you: chaabi, oriental, modern…',
        'service_photographe' => 'A photographer to capture every moment: photo and video packages.',
        'service_limousine' => 'Arrive like royalty: our limousine drives you on the big day.',
        'devis_texte' => 'A question about a venue or a service? Write to us, we reply quickly.',
    ],

    'luxe' => [
        'marquee' => ['Weddings', 'Engagements', 'Henna nights', 'Parties', 'Receptions', 'Gala dinners'],
        'decouvrir' => 'Discover',
        'defiler' => 'Scroll',
        'programmer_surtitre' => 'New',
        'programmer_titre' => 'Imagine your wedding in 2 minutes',
        'programmer_texte' => 'Answer a few questions: date, venue, moments, music, photos… An advisor calls you back with a tailor-made proposal.',
        'artistes_titre' => 'The artists who bring your nights to life',
        'espaces' => ['interieur' => 'Indoor venue', 'plein_air' => 'Outdoor', 'mixte' => 'Indoor & outdoor'],
    ],

    'demande' => [
        'titre' => 'Request a quote',
        'sous_titre' => 'Quick answer, no commitment.',
        'sujet' => 'Your request: :sujet',
        'message_aide' => 'Your wishes, your questions…',
    ],

    'artistes' => [
        'titre' => 'Our artists',
        'intro' => 'Singers, DJs and entertainers: discover them in photos and videos, and book the one who will get your guests dancing.',
        'vide' => 'Our artists are coming to the website soon.',
        'photos' => 'Photos', 'videos' => 'Videos',
        'nb_photos' => '{1} :count photo|[2,*] :count photos', 'nb_videos' => '{1} :count video|[2,*] :count videos',
        'lire' => 'Play the video', 'voir_sur' => 'View on :reseau',
        'autres' => 'Our other artists',
        'devis' => 'Book :nom for your party',
        'decouvrir' => 'Photos and videos', 'tous' => 'See all our artists',
    ],

    'prestations' => [
        'photographe' => [
            'titre' => 'Photographer & video',
            'intro' => 'Every glance, every tear of joy, every burst of laughter: we keep the most beautiful images of your day.',
            'packs' => 'Our packages',
            'devis' => 'Book the photographer',
        ],
        'limousine' => [
            'titre' => 'Wedding limousine',
            'intro' => 'An unforgettable arrival: our limousine and its chauffeur drive you in style on your big day.',
            'voiture' => 'Our car',
            'devis' => 'Book the limousine',
            'atouts' => ['Professional chauffeur', 'Floral decoration', 'Tailor-made route'],
        ],
        'en_images' => 'In pictures',
        'troupe_titre' => 'Live band',
    ],

    'apropos' => [
        'titre' => 'About Queen Park',
        'intro' => 'A celebration house in Mornag, designed to make your most beautiful day also the simplest.',
        'histoire' => 'Our story',
        'engagements_titre' => 'Our commitments',
        'engagements' => [
            ['bi-gem', 'Everything in one place', 'Venue, service, music, photos and limousine: a single contact for your whole celebration.'],
            ['bi-people', 'A team by your side', 'From the first meeting to the last dance, our teams are with you at every step.'],
            ['bi-stars', 'Attention to detail', 'Decoration, lighting, table service: every detail is prepared so your guests feel welcome.'],
            ['bi-shield-check', 'Peace of mind on the day', 'A clear schedule and a manager on site all evening: all you have to do is enjoy.'],
        ],
        'lieu' => 'Visit us',
        'lieu_texte' => 'Come and see our venues: book a visit by phone or on WhatsApp.',
    ],

    'programmer' => [
        'courts' => ['quand' => 'Date', 'lieu' => 'Venue', 'moments' => 'Moments', 'invites' => 'Guests', 'animation' => 'Music', 'extras' => 'Extras', 'coordonnees' => 'Contact'],
        'titre' => 'Plan my wedding at Queen Park',
        'intro' => 'A few questions to understand your project: an advisor calls you back with a tailor-made proposal.',
        'commencer' => 'Start', 'duree' => 'About 2 minutes · no commitment',
        'etape' => 'Step :n of :total', 'precedent' => 'Back', 'suivant' => 'Continue', 'passer' => 'Skip this question',
        'quand' => [
            'titre' => 'When do you dream of getting married?',
            'date' => 'An exact date', 'periode' => 'A period', 'indecis' => 'Not decided yet',
            'date_texte' => 'You already know the day', 'periode_texte' => 'A month, a season', 'indecis_texte' => 'Let’s talk about it',
            'mois' => 'Month', 'annee' => 'Year',
            'libre' => 'Good news: at least one venue is still free that day.',
            'complet' => 'All our venues are already booked that day: try another date or choose a period.',
        ],
        'lieu' => [
            'titre' => 'Indoors or outdoors?',
            'interieur' => 'Indoor venue', 'interieur_texte' => 'Chandeliers, light and comfort in every season',
            'plein_air' => 'Outdoors', 'plein_air_texte' => 'Under the stars, in the gardens',
            'indifferent' => 'I like both', 'indifferent_texte' => 'Advise me',
            'salle' => 'Already dreaming of a venue?', 'salle_aucune' => 'Let us advise you',
        ],
        'moments' => [
            'titre' => 'Which moments do you want to live?', 'aide' => 'Several choices possible.',
            'contrat' => 'Marriage contract table', 'contrat_texte' => 'Signing the contract in front of your loved ones',
            'reception' => 'Reception', 'reception_texte' => 'Welcoming your guests',
            'diner' => 'Dinner', 'diner_texte' => 'A seated dinner',
            'soiree' => 'Evening party', 'soiree_texte' => 'Dancing until the end of the night',
        ],
        'invites' => ['titre' => 'How many guests?', 'aide' => 'An estimate is enough.', 'unite' => 'guests'],
        'animation' => [
            'titre' => 'What atmosphere for your evening?',
            'troupe' => 'Live band', 'troupe_texte' => 'Live musicians and singers',
            'artistes' => 'Artists & DJs', 'artistes_aide' => 'Choose your favourite artists (optional).',
        ],
        'extras' => [
            'titre' => 'The final details',
            'photographe' => 'Photographer', 'photographe_texte' => 'Photos and video of your day',
            'limousine' => 'Limousine', 'limousine_texte' => 'The couple’s arrival',
            'pack' => 'Preferred photo package', 'pack_conseil' => 'Advise me',
        ],
        'coordonnees' => ['titre' => 'How can we reach you?', 'aide' => 'An advisor will call you to finalise your quote.'],
        'recap' => [
            'titre' => 'Your wedding at a glance', 'modifier' => 'Edit', 'envoyer' => 'Send my project',
            'date' => 'Date', 'lieu' => 'Setting', 'salle' => 'Venue', 'moments' => 'Moments', 'invites' => 'Guests', 'animation' => 'Atmosphere', 'extras' => 'Services',
            'aucun' => 'Nothing yet', 'a_definir' => 'To be decided together',
        ],
        'merci' => [
            'titre' => 'Your project is in good hands',
            'texte' => 'A Queen Park advisor will call you very soon on :tel with a tailor-made quote.',
            'recommencer' => 'Start again',
        ],
        'erreurs' => ['quand' => 'Choose a date or a period.', 'moments' => 'Choose at least one moment.', 'lieu' => 'Choose an option.'],
    ],
];
