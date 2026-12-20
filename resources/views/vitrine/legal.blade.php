@php
    // Pages légales du site (en français) : confidentialité, conditions d'utilisation, suppression des données.
    // Adresses demandées par Meta pour l'application Facebook / Instagram de Queen Park.
    $s = config('queenpark.societe');
    $email = $s['email'];
    $tel = implode(' / ', $s['telephones']);
    $whatsapp = 'https://wa.me/'.$s['whatsapp'];
    $maj = '20 décembre 2026';
    $titres = [
        'confidentialite' => ['Politique de confidentialité', 'Quelles données nous recevons, pourquoi, et vos droits.'],
        'conditions' => ['Conditions d\'utilisation', 'Les règles d\'utilisation du site et de nos messageries.'],
        'suppression' => ['Suppression de vos données', 'Comment nous demander d\'effacer vos informations.'],
    ];
    [$titre, $intro] = $titres[$page];
@endphp
<x-vitrine.page :titre="$titre" :description="$intro">
    <x-vitrine.bandeau surtitre="Queen Park" :titre="$titre" :intro="$intro" />

    <section class="py-20 lg:py-28" dir="ltr" lang="fr">
        <div class="v-conteneur max-w-3xl space-y-8 text-[1.02rem] leading-relaxed text-marque-950/85 [&_h2]:mt-12 [&_h2]:font-titre [&_h2]:text-3xl [&_h2]:text-marque-950 [&_li]:ms-5 [&_li]:list-disc [&_a]:text-marque-800 [&_a]:underline">
            <p class="text-sm text-marque-950/60">Dernière mise à jour : {{ $maj }}</p>

            @if ($page === 'confidentialite')
                <p>La présente politique explique comment la <b>{{ $s['nom'] }}</b> (« Queen Park »), {{ $s['adresse'] }}, traite les données personnelles reçues par son site, ses formulaires et ses messageries (Facebook Messenger, Instagram, WhatsApp). Contact : <a href="mailto:{{ $email }}">{{ $email }}</a> · {{ $tel }}.</p>

                <h2>Les données que nous recevons</h2>
                <ul>
                    <li><b>Demandes de devis et de disponibilité</b> sur le site : nom, téléphone, e-mail, type et date de la fête, nombre d'invités, services souhaités et votre message.</li>
                    <li><b>Messages et commentaires Facebook et Instagram</b> adressés à Queen Park : le nom de votre profil, l'identifiant que Meta nous transmet pour vous répondre, et le contenu de vos messages ou commentaires.</li>
                    <li><b>Clients sous contrat</b> : les informations nécessaires au contrat, aux paiements et à l'organisation de la fête.</li>
                    <li><b>Mesure d'audience</b> du site (Google Analytics, si elle est activée) : pages vues, de façon statistique.</li>
                </ul>

                <h2>Pourquoi</h2>
                <ul>
                    <li>Répondre à vos questions et à vos demandes de devis, vérifier une date, vous rappeler.</li>
                    <li>Préparer et exécuter votre contrat (réservation, paiements, organisation, rappels par WhatsApp ou SMS).</li>
                    <li>Améliorer notre site et notre service.</li>
                </ul>
                <p>Nous ne vendons ni ne louons jamais vos données.</p>

                <h2>Réponses automatiques sur Facebook et Instagram</h2>
                <p>Pour vous répondre rapidement, à toute heure, les messages et commentaires reçus sur nos pages Facebook et Instagram peuvent recevoir une réponse rédigée par un <b>assistant automatique</b> fondé sur l'intelligence artificielle (Claude, de la société Anthropic). Le contenu de la conversation lui est transmis uniquement pour rédiger la réponse. L'assistant ne donne pas de prix et ne confirme aucune réservation : seuls le devis et le contrat signés font foi. Notre équipe suit les conversations et peut reprendre la main à tout moment ; il suffit de demander à parler à une personne.</p>

                <h2>Qui y a accès</h2>
                <ul>
                    <li>L'équipe de Queen Park, selon ses fonctions.</li>
                    <li>Nos prestataires techniques, seulement pour le service rendu : hébergement du site, Meta (Messenger, Instagram, WhatsApp), Anthropic (assistant automatique), Google (mesure d'audience), opérateur SMS.</li>
                </ul>

                <h2>Combien de temps</h2>
                <ul>
                    <li>Demandes et conversations sans suite : 3 ans au plus après le dernier échange.</li>
                    <li>Contrats, factures et paiements : la durée imposée par la loi pour les documents comptables.</li>
                </ul>

                <h2>Vos droits</h2>
                <p>Conformément à la loi organique n° 2004-63 du 27 juillet 2004 sur la protection des données à caractère personnel, vous pouvez accéder à vos données, les faire corriger, vous opposer à leur traitement ou demander leur suppression : écrivez-nous à <a href="mailto:{{ $email }}">{{ $email }}</a> ou sur <a href="{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp</a>. Voir aussi <a href="{{ route('vitrine.suppression') }}">la suppression de vos données</a>. Vous pouvez également saisir l'Instance nationale de protection des données personnelles (INPDP).</p>

            @elseif ($page === 'conditions')
                <p>Le site {{ request()->getHost() }} et les pages Facebook et Instagram de Queen Park sont édités par la <b>{{ $s['nom'] }}</b>, {{ $s['adresse'] }} ({{ $email }} · {{ $tel }}). En les utilisant, vous acceptez les conditions ci-dessous.</p>

                <h2>Informations du site</h2>
                <p>Les descriptions, photos et disponibilités sont données à titre indicatif. Une date n'est réservée qu'après la signature du contrat et le versement prévu. Les prix sont communiqués dans un devis ; seuls le devis et le contrat signés engagent Queen Park.</p>

                <h2>Messageries et assistant automatique</h2>
                <p>Les réponses envoyées sur Facebook Messenger et Instagram peuvent être rédigées par un assistant automatique. Elles servent à vous informer et à recueillir votre demande ; elles peuvent contenir des imprécisions et ne valent ni devis, ni réservation, ni engagement. Vous pouvez à tout moment demander à échanger avec un membre de l'équipe.</p>

                <h2>Utilisation correcte</h2>
                <p>Vous vous engagez à fournir des informations exactes et à ne pas utiliser le site ou nos messageries pour envoyer des contenus illicites, injurieux ou publicitaires.</p>

                <h2>Propriété</h2>
                <p>Les textes, photos, vidéos, logos et la marque Queen Park sont protégés. Toute reproduction sans autorisation écrite est interdite.</p>

                <h2>Données personnelles</h2>
                <p>Voir notre <a href="{{ route('vitrine.confidentialite') }}">politique de confidentialité</a>.</p>

                <h2>Droit applicable</h2>
                <p>Ces conditions sont soumises au droit tunisien. En cas de litige, et à défaut d'accord amiable, les tribunaux de Ben Arous sont compétents.</p>

            @else
                <p>Vous pouvez demander à tout moment la suppression des données que Queen Park a reçues de vous, notamment par Facebook, Instagram ou le site.</p>

                <h2>Comment faire</h2>
                <ul>
                    <li>Par e-mail à <a href="mailto:{{ $email }}?subject=Suppression%20de%20mes%20donn%C3%A9es">{{ $email }}</a>, objet « Suppression de mes données » ;</li>
                    <li>ou par <a href="{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp</a> ;</li>
                    <li>ou en nous écrivant « supprimer mes données » sur Messenger ou Instagram : un membre de l'équipe prend alors la conversation.</li>
                </ul>
                <p>Indiquez votre nom, le numéro de téléphone donné et, pour Facebook ou Instagram, le nom de votre profil, afin que nous retrouvions vos informations.</p>

                <h2>Ce que nous supprimons</h2>
                <p>Dans un délai de 30 jours, nous effaçons vos conversations Messenger et Instagram, vos demandes de devis et votre fiche de contact. Nous vous confirmons la suppression par le même moyen.</p>

                <h2>Ce que nous devons garder</h2>
                <p>Si vous êtes client, les contrats, factures et paiements sont conservés pendant la durée imposée par la loi, puis supprimés.</p>

                <p>Pour en savoir plus : <a href="{{ route('vitrine.confidentialite') }}">politique de confidentialité</a>.</p>
            @endif
        </div>
    </section>
</x-vitrine.page>
