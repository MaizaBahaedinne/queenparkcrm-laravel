# Queen Park — salles des fêtes et de mariage à Mornag (Ben Arous, Tunisie)

> Queen Park est un domaine de réception à Mornag, dans le gouvernorat de Ben Arous. Il accueille les mariages, les fiançailles et les soirées dans {!! $salles->count() ?: 'plusieurs' !!} salles de réception, avec sur place une troupe musicale, des artistes et DJ, un photographe et une limousine pour les mariés.

## Informations clés

- Nom : Queen Park ({!! $societe['nom'] !!})
- Type : salle des fêtes, salle de mariage, domaine de réception
- Adresse : {!! $societe['adresse'] !!}, Tunisie
- Coordonnées GPS : {!! config('queenpark.vitrine.geo.lat') !!}, {!! config('queenpark.vitrine.geo.lng') !!}
- Téléphone : {!! implode(' / ', $societe['telephones']) !!}
- WhatsApp : https://wa.me/{!! $societe['whatsapp'] !!}
- E-mail : {!! $societe['email'] !!}
- Langues parlées : français, arabe, anglais
@if ($salles->max('capacite'))
- Capacité : jusqu'à {!! $salles->max('capacite') !!} invités dans une même salle
@endif
@if ($satisfaction)
- Satisfaction des mariés : {!! $satisfaction !!} % ({!! $nbAvis !!} {!! $nbAvis > 1 ? 'évaluations remplies' : 'évaluation remplie' !!} le soir même de la fête)
@endif
@if ($fetes)
- Plus de {!! $fetes !!} fêtes célébrées
@endif
- Tarifs : sur devis, selon la date, la salle et les services choisis

## Salles

@foreach ($salles as $s)
- [{!! $s->salle?->nom !!}]({!! route('vitrine.salle', ['langue' => 'fr', 'slug' => $s->slug]) !!}){!! $s->capacite ? ' — jusqu\'à '.$s->capacite.' invités' : '' !!}{!! $s->traduit('accroche', 'fr') ? ' : '.$s->traduit('accroche', 'fr') : '' !!}
@endforeach

## Services sur place

- Troupe musicale traditionnelle tunisienne, avec chanteurs
- Artistes et DJ
- Photographe et vidéo
- Limousine pour les mariés
- Plus de détails : {!! route('vitrine.services', ['langue' => 'fr']) !!}

## Pages utiles

- Accueil : {!! route('vitrine.accueil', ['langue' => 'fr']) !!} (arabe : {!! route('vitrine.accueil', ['langue' => 'ar']) !!}, anglais : {!! route('vitrine.accueil', ['langue' => 'en']) !!})
- Vérifier si une date est libre : {!! route('vitrine.disponibilite', ['langue' => 'fr']) !!}
- Demander un devis : {!! route('vitrine.devis', ['langue' => 'fr']) !!}
- Programmer son mariage (simulateur en quelques questions : date, salle, moments, musique, photographe, limousine) : {!! route('vitrine.programmer', ['langue' => 'fr']) !!}
- Nos artistes (photos et vidéos) : {!! route('vitrine.artistes', ['langue' => 'fr']) !!}
- Photographe : {!! route('vitrine.photographe', ['langue' => 'fr']) !!}
- Limousine des mariés : {!! route('vitrine.limousine', ['langue' => 'fr']) !!}
- À propos de Queen Park : {!! route('vitrine.apropos', ['langue' => 'fr']) !!}
- Avis des mariés : {!! route('vitrine.avis', ['langue' => 'fr']) !!}
- Galerie photos : {!! route('vitrine.galerie', ['langue' => 'fr']) !!}
- Itinéraire : {!! $ficheGoogle ?: config('queenpark.vitrine.fiche_maps') !!}
@if ($faq->isNotEmpty())
- Questions fréquentes : {!! route('vitrine.faq', ['langue' => 'fr']) !!}
@endif
@if ($articles->isNotEmpty())
- Conseils & mariages (blog) : {!! route('vitrine.blog', ['langue' => 'fr']) !!}
@endif
@if (! empty($societe['facebook']) || ! empty($societe['instagram']))

## Réseaux sociaux

@foreach (['Facebook' => $societe['facebook'] ?? null, 'Instagram' => $societe['instagram'] ?? null, 'TikTok' => $societe['tiktok'] ?? null] as $reseau => $lien)
@if ($lien)
- {!! $reseau !!} : {!! $lien !!}
@endif
@endforeach
@endif
@if ($faq->isNotEmpty())

## Questions fréquentes

@foreach ($faq as $q)
### {!! $q->question_fr !!}

{!! $q->reponse_fr !!}

@endforeach
@endif
@if ($articles->isNotEmpty())

## Articles du blog

@foreach ($articles as $a)
- [{!! $a->titre_fr !!}]({!! route('vitrine.article', ['langue' => 'fr', 'slug' => $a->slug]) !!}) : {!! $a->resume('fr') !!}
@endforeach
@endif
