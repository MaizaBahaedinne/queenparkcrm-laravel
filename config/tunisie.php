<?php

/*
 * Gouvernorats de Tunisie : centre (chef-lieu, lat,lng) et villes (délégations et localités courantes).
 * Sert aux listes « gouvernorat / ville » du trajet de la limousine et au calcul de l'itinéraire
 * quand un lieu n'a pas de point sur la carte.
 */
return [
    'gouvernorats' => [
        'Tunis' => ['centre' => '36.806500,10.181500', 'villes' => [
            'Bab El Bhar', 'Bab Souika', 'Carthage', 'Cité El Khadra', 'Djebel Jelloud', 'El Kabaria', 'El Menzah', 'El Omrane',
            'El Omrane Supérieur', 'El Ouardia', 'Ettahrir', 'Ezzouhour', 'Hraïria', 'La Goulette', 'La Marsa', 'Le Bardo', 'Le Kram',
            'Les Berges du Lac', 'Médina', 'Séjoumi', 'Sidi Bou Saïd', 'Sidi El Béchir', 'Sidi Hassine',
        ]],
        'Ariana' => ['centre' => '36.862500,10.195600', 'villes' => [
            'Ariana Ville', 'Borj Louzir', 'Chotrana', 'El Ghazela', 'Ennasr', 'Ettadhamen', 'Kalâat el-Andalous', 'La Soukra',
            'Mnihla', 'Raoued', 'Sidi Thabet',
        ]],
        'Ben Arous' => ['centre' => '36.753100,10.218900', 'villes' => [
            'Ben Arous', 'Bou Mhel el-Bassatine', 'El Mourouj', 'Ezzahra', 'Fouchana', 'Hammam Chott', 'Hammam Lif', 'Medina Jedida',
            'Mégrine', 'Mohamedia', 'Mornag', 'Radès',
        ]],
        'Manouba' => ['centre' => '36.810100,10.095600', 'villes' => [
            'Borj El Amri', 'Den Den', 'Douar Hicher', 'El Batan', 'Jedaida', 'Manouba', 'Mornaguia', 'Oued Ellil', 'Tebourba',
        ]],
        'Nabeul' => ['centre' => '36.456100,10.737600', 'villes' => [
            'Béni Khalled', 'Béni Khiar', 'Bou Argoub', 'Dar Chaâbane El Fehri', 'El Haouaria', 'El Mida', 'Grombalia', 'Hammam Ghezèze',
            'Hammamet', 'Kélibia', 'Korba', 'Menzel Bouzelfa', 'Menzel Temime', 'Nabeul', 'Soliman', 'Takelsa', 'Yasmine Hammamet',
        ]],
        'Zaghouan' => ['centre' => '36.402900,10.142900', 'villes' => [
            'Bir Mcherga', 'El Fahs', 'Nadhour', 'Saouaf', 'Zaghouan', 'Zriba',
        ]],
        'Bizerte' => ['centre' => '37.274400,9.873900', 'villes' => [
            'Bizerte Nord', 'Bizerte Sud', 'El Alia', 'Ghar El Melh', 'Ghezala', 'Joumine', 'Mateur', 'Menzel Bourguiba', 'Menzel Jemil',
            'Ras Jebel', 'Sejnane', 'Tinja', 'Utique', 'Zarzouna',
        ]],
        'Béja' => ['centre' => '36.725600,9.181700', 'villes' => [
            'Amdoun', 'Béja Nord', 'Béja Sud', 'Goubellat', 'Medjez El Bab', 'Nefza', 'Téboursouk', 'Testour', 'Thibar',
        ]],
        'Jendouba' => ['centre' => '36.501100,8.780200', 'villes' => [
            'Aïn Draham', 'Balta-Bou Aouane', 'Bou Salem', 'Fernana', 'Ghardimaou', 'Jendouba', 'Jendouba Nord', 'Oued Meliz', 'Tabarka',
        ]],
        'Le Kef' => ['centre' => '36.182200,8.714800', 'villes' => [
            'Dahmani', 'Djerissa', 'El Ksour', 'Kalâat Khasba', 'Kalâat Senan', 'Le Kef Est', 'Le Kef Ouest', 'Nebeur',
            'Sakiet Sidi Youssef', 'Sers', 'Tajerouine', 'Touiref',
        ]],
        'Siliana' => ['centre' => '36.084900,9.370800', 'villes' => [
            'Bargou', 'Bou Arada', 'Bourouis', 'El Aroussa', 'El Krib', 'Er Rouhia', 'Gaâfour', 'Kesra', 'Makthar', 'Siliana Nord', 'Siliana Sud',
        ]],
        'Sousse' => ['centre' => '35.825600,10.608400', 'villes' => [
            'Akouda', 'Bouficha', 'Enfidha', 'Hammam Sousse', 'Hergla', 'Kalâa Kebira', 'Kalâa Seghira', 'Kondar', 'M\'saken',
            'Port El Kantaoui', 'Sidi Bou Ali', 'Sidi El Hani', 'Sousse Jawhara', 'Sousse Médina', 'Sousse Riadh', 'Sousse Sidi Abdelhamid',
            'Zaouiet Ksibet Thrayet',
        ]],
        'Monastir' => ['centre' => '35.764300,10.811300', 'villes' => [
            'Bekalta', 'Bembla', 'Beni Hassen', 'Jemmal', 'Ksar Hellal', 'Ksibet El Médiouni', 'Moknine', 'Monastir', 'Ouerdanine',
            'Sahline', 'Sayada-Lamta-Bou Hajar', 'Teboulba', 'Zéramdine',
        ]],
        'Mahdia' => ['centre' => '35.504700,11.062200', 'villes' => [
            'Bou Merdes', 'Chebba', 'Chorbane', 'El Jem', 'Hebira', 'Ksour Essef', 'Mahdia', 'Malloulech', 'Ouled Chamekh',
            'Sidi Alouane', 'Souassi',
        ]],
        'Sfax' => ['centre' => '34.740600,10.760300', 'villes' => [
            'Agareb', 'Bir Ali Ben Khalifa', 'El Amra', 'El Hencha', 'Ghraïba', 'Jebiniana', 'Kerkennah', 'Mahrès', 'Menzel Chaker',
            'Sakiet Eddaïer', 'Sakiet Ezzit', 'Sfax Ouest', 'Sfax Sud', 'Sfax Ville', 'Skhira', 'Thyna',
        ]],
        'Kairouan' => ['centre' => '35.678100,10.096300', 'villes' => [
            'Bouhajla', 'Chebika', 'Cherarda', 'El Alâa', 'Haffouz', 'Hajeb El Ayoun', 'Kairouan Nord', 'Kairouan Sud', 'Nasrallah',
            'Oueslatia', 'Sbikha',
        ]],
        'Kasserine' => ['centre' => '35.167600,8.836500', 'villes' => [
            'Djedeliane', 'El Ayoun', 'Ezzouhour', 'Fériana', 'Foussana', 'Hassi El Ferid', 'Hidra', 'Kasserine Nord', 'Kasserine Sud',
            'Majel Bel Abbès', 'Sbeïtla', 'Sbiba', 'Thala',
        ]],
        'Sidi Bouzid' => ['centre' => '35.038200,9.484900', 'villes' => [
            'Bir El Hafey', 'Cebbala Ouled Asker', 'Jilma', 'Meknassy', 'Menzel Bouzaiane', 'Mezzouna', 'Ouled Haffouz', 'Regueb',
            'Sidi Ali Ben Aoun', 'Sidi Bouzid Est', 'Sidi Bouzid Ouest', 'Souk Jedid',
        ]],
        'Gabès' => ['centre' => '33.881500,10.098200', 'villes' => [
            'El Hamma', 'Gabès Médina', 'Gabès Ouest', 'Gabès Sud', 'Ghannouch', 'Mareth', 'Matmata', 'Menzel El Habib', 'Métouia',
            'Nouvelle Matmata',
        ]],
        'Médenine' => ['centre' => '33.354900,10.505500', 'villes' => [
            'Ben Gardane', 'Beni Khedache', 'Djerba Ajim', 'Djerba Houmt Souk', 'Djerba Midoun', 'Médenine Nord', 'Médenine Sud',
            'Sidi Makhlouf', 'Zarzis',
        ]],
        'Tataouine' => ['centre' => '32.929700,10.451800', 'villes' => [
            'Bir Lahmar', 'Dhehiba', 'Ghomrassen', 'Remada', 'Smâr', 'Tataouine Nord', 'Tataouine Sud',
        ]],
        'Gafsa' => ['centre' => '34.425000,8.784200', 'villes' => [
            'Belkhir', 'El Guettar', 'El Ksar', 'Gafsa Nord', 'Gafsa Sud', 'Mdhilla', 'Métlaoui', 'Oum El Araies', 'Redeyef', 'Sened', 'Sidi Aïch',
        ]],
        'Tozeur' => ['centre' => '33.919700,8.133500', 'villes' => [
            'Degache', 'Hazoua', 'Nefta', 'Tameghza', 'Tozeur',
        ]],
        'Kébili' => ['centre' => '33.704400,8.969000', 'villes' => [
            'Douz Nord', 'Douz Sud', 'Faouar', 'Kébili Nord', 'Kébili Sud', 'Souk Lahad',
        ]],
    ],

    // Cadre de la Tunisie : un point hors de ce cadre est refusé.
    'cadre' => ['lat_min' => 30.2, 'lat_max' => 37.6, 'lng_min' => 7.4, 'lng_max' => 11.7],
];
