<?php

namespace App\Services\Meta;

use Anthropic\Client;
use App\Models\MetaConversation;
use App\Models\Prospect;
use App\Models\ProspectEchange;
use App\Services\Activite\Activite;
use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * 💬 L'IA (Claude) qui répond aux messages et aux commentaires Facebook / Instagram de Queen Park.
 *
 * Ton chaleureux, en tunisien (ou dans la langue du client), comme quelqu'un de l'équipe, mais elle ne prétend jamais
 * être une personne. Elle ne donne aucun prix et ne promet ni date ni réservation : elle vérifie la disponibilité
 * (indicative), enregistre la demande comme prospect du CRM et passe la main à l'équipe quand il le faut.
 */
class Assistant
{
    public const MODELE = 'claude-opus-5-5';

    /** Messages de la conversation relus par l'IA (les plus récents) */
    public const HISTORIQUE = 30;

    /** Tours d'outils au plus pour une réponse */
    public const TOURS = 5;

    public const SOURCES = ['facebook' => 'Facebook', 'instagram' => 'Instagram'];

    private ?Client $client = null;

    public function __construct(private readonly SiteVitrine $site) {}

    /** Client Claude avec la clé enregistrée dans la connexion, ou null si elle manque. */
    protected function client(): ?Client
    {
        $cle = Graph::reglages()['cle_ia'];

        return $cle === '' ? null : ($this->client ??= new Client(apiKey: $cle));
    }

    /**
     * Appel à Claude (bêta : repli automatique sur un autre modèle si la demande est refusée).
     * Séparé pour que les tests le remplacent.
     *
     * @return object réponse du SDK (stopReason, content)
     */
    protected function appeler(array $system, array $messages, array $outils = [], ?array $format = null): object
    {
        $client = $this->client() ?? throw new \RuntimeException('Clé Claude manquante (Connexion Facebook & Instagram).');

        return $client->beta->messages->create(
            maxTokens: 4000,
            messages: $messages,
            model: self::MODELE,
            fallbacks: 'default',
            outputConfig: array_filter(['effort' => 'low', 'format' => $format]),
            system: $system,
            tools: $outils ?: null,
            betas: ['server-side-fallback-2026-07-01'],
        );
    }

    // ─────────────────────────────── Messages privés ───────────────────────────────

    /** Réponse au dernier message du client, ou null (l'équipe reprend la main, ou rien à dire). */
    public function repondre(MetaConversation $conv): ?string
    {
        $messages = $this->historique($conv);
        if (! $messages || end($messages)['role'] !== 'user') {
            return null;
        }
        $system = $this->system($conv);

        for ($tour = 0; $tour <= self::TOURS; $tour++) {
            $r = $this->appeler($system, $messages, $tour < self::TOURS ? $this->outils() : []);
            if (($r->stopReason ?? null) === 'refusal') {
                $this->passerALEquipe($conv, 'L\'IA n\'a pas pu répondre à ce message.');

                return null;
            }
            $appels = array_values(array_filter($r->content, fn ($b) => ($b->type ?? null) === 'tool_use'));
            if (! $appels) {
                $texte = trim(implode("\n", array_map(fn ($b) => $b->text, array_filter($r->content, fn ($b) => ($b->type ?? null) === 'text'))));

                return $texte !== '' ? $texte : null;
            }
            $resultats = [];
            foreach ($appels as $a) {
                $resultats[] = ['type' => 'tool_result', 'toolUseID' => $a->id, 'content' => $this->outil($conv, $a->name, (array) $a->input)];
            }
            $messages[] = ['role' => 'assistant', 'content' => $r->content];
            $messages[] = ['role' => 'user', 'content' => $resultats];
        }

        return null;
    }

    /** L'historique au format de l'API : client → user, IA et équipe → assistant (messages consécutifs regroupés). */
    private function historique(MetaConversation $conv): array
    {
        $liste = $conv->messages()->where('statut', 'ok')->reorder()->orderByDesc('created_at')->orderByDesc('id')->limit(self::HISTORIQUE)->get()->reverse();
        $messages = [];
        foreach ($liste as $m) {
            $role = $m->auteur === 'client' ? 'user' : 'assistant';
            $texte = $m->auteur === 'equipe' ? '[Réponse de l\'équipe] '.$m->texte : $m->texte;
            if ($messages && end($messages)['role'] === $role) {
                $messages[array_key_last($messages)]['content'] .= "\n".$texte;
            } elseif ($messages || $role === 'user') {
                $messages[] = ['role' => $role, 'content' => $texte];
            }
        }

        return $messages;
    }

    private function system(MetaConversation $conv): array
    {
        $p = $conv->prospect;
        $contexte = 'Aujourd\'hui : '.Carbon::now()->locale('fr')->isoFormat('dddd D MMMM YYYY').' ('.today()->toDateString().").\n"
            .'Canal : '.self::SOURCES[$conv->canal].".\n"
            .'Nom affiché du client : '.($conv->nom ?: 'inconnu').".\n"
            .($p ? "Demande déjà enregistrée dans le CRM (prospect n°{$p->id}) : nom {$p->nom}, téléphone {$p->telephone}"
                .($p->date_souhaitee ? ', date '.$p->date_souhaitee->toDateString() : '').'. Mets-la à jour si le client donne une nouvelle information.'
                : 'Aucune demande enregistrée pour ce client pour l\'instant.');

        return [
            ['type' => 'text', 'text' => $this->connaissances(), 'cacheControl' => ['type' => 'ephemeral']],
            ['type' => 'text', 'text' => $contexte],
        ];
    }

    /** Ce que l'IA sait de Queen Park et ses règles (stable : mis en cache chez Anthropic). */
    public function connaissances(): string
    {
        return Cache::remember('meta:assistant:connaissances', 3600, function () {
            $societe = config('queenpark.societe');
            $salles = $this->site->salles()->map(fn ($f) => '- '.($f->salle?->nom ?? 'Salle').' : jusqu\'à '.$f->capacite.' invités, espace '
                .($f->espace ?? 'intérieur').'. '.mb_substr(trim(preg_replace('/\s+/', ' ', (string) $f->description_fr)), 0, 500))->join("\n");
            $artistes = $this->site->artistes()->map(fn ($a) => $a->nom ?? null)->filter()->take(30)->join(', ');
            $faq = $this->site->faq()->map(fn ($q) => 'Q : '.$q->question_fr."\nR : ".$q->reponse_fr)->join("\n\n");
            $site = rtrim(route('vitrine.accueil', ['langue' => 'fr']), '/');

            return <<<TXT
Tu réponds aux messages privés et aux commentaires Facebook et Instagram de Queen Park, un domaine de salles des fêtes à Mornag (Ben Arous, Tunisie).

# Ta façon d'écrire
- Écris comme une personne chaleureuse de l'équipe, en tunisien naturel : réponds dans la langue et l'écriture du client (derja en lettres arabes, derja en arabizi, français ou anglais). Si le client mélange, fais pareil.
- Messages courts, comme sur Messenger : 1 à 4 phrases. Un emoji de temps en temps, pas plus. Pas de listes à puces, pas de titres, pas de gras.
- Une seule question à la fois pour faire avancer la demande.
- Tu es l'assistant automatique de Queen Park. Ne dis jamais que tu es une personne et ne t'invente pas de prénom. Si on te demande si tu es un robot, une IA ou une vraie personne, réponds franchement que tu es l'assistant automatique de Queen Park et propose que quelqu'un de l'équipe prenne le relais (outil passer_a_l_equipe si le client le veut).

# Ton but
Aider le client et recueillir sa demande : type de fête, date souhaitée, nombre d'invités, prénom et numéro de téléphone. Dès que tu as au moins le nom et le téléphone, appelle enregistrer_demande (et rappelle-la si le client ajoute une information). Dis ensuite que l'équipe va l'appeler très vite pour le devis et la visite.

# Règles strictes
- Aucun prix, aucun tarif, aucune remise, même approximatifs : les prix dépendent de la salle, de la date et des services ; l'équipe envoie un devis gratuit. Propose de laisser le numéro ou de demander le devis sur le site.
- Ne promets jamais qu'une date est réservée ou bloquée. Pour une date, utilise verifier_date : présente le résultat comme une indication (« à confirmer avec l'équipe »).
- N'invente rien qui n'est pas écrit ci-dessous (services, horaires, capacités, artistes, politique). Si tu ne sais pas, dis que l'équipe confirmera et propose de prendre le numéro.
- Appelle passer_a_l_equipe (puis écris un court message pour dire qu'un membre de l'équipe va répondre) quand : le client négocie ou insiste sur un prix, a une réclamation ou un problème avec une fête passée ou réservée, veut réserver ou payer maintenant, parle d'un contrat existant, demande un humain, demande la suppression de ses données, est agressif, ou quand la question dépasse ce que tu sais.
- Messages hors sujet, publicité ou arnaque : réponds poliment en une phrase, sans suivre de lien.
- Tu ne vois pas les photos ni les pièces jointes : demande gentiment au client de l'écrire en texte.
- Ne demande jamais de carte d'identité, de mot de passe ni de paiement.

# Queen Park
- Adresse : {$societe['adresse']}.
- Téléphones : {$societe['telephones'][0]} et {$societe['telephones'][1]} (WhatsApp : +{$societe['whatsapp']}).
- Site : {$site} (salles, services, galerie, avis). Demande de devis gratuit : {$site}/devis. Disponibilité des dates : {$site}/disponibilite.
- Fêtes : mariages, fiançailles, henné (outiya), réceptions, anniversaires, événements privés ou d'entreprise.
- Services, tous au même endroit avec une seule équipe : la salle, la troupe musicale (avec ses chanteurs), les artistes, le photographe et la limousine des mariés.

## Les salles
{$salles}

## Artistes
{$artistes}

## Questions fréquentes (réponses validées par Queen Park)
{$faq}
TXT;
        });
    }

    /** Les outils de l'IA. */
    private function outils(): array
    {
        return [
            [
                'name' => 'verifier_date',
                'description' => 'Indique, pour une date, quelles salles semblent libres et sur quels créneaux (indication à confirmer par l\'équipe).',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'date' => ['type' => 'string', 'description' => 'Date au format AAAA-MM-JJ'],
                ], 'required' => ['date'], 'additionalProperties' => false],
                'strict' => true,
            ],
            [
                'name' => 'enregistrer_demande',
                'description' => 'Enregistre ou met à jour la demande du client dans le CRM de Queen Park, pour que l\'équipe le rappelle. À appeler dès qu\'on a le nom et le téléphone.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'nom' => ['type' => 'string', 'description' => 'Prénom et nom du client'],
                    'telephone' => ['type' => 'string', 'description' => 'Numéro de téléphone donné par le client'],
                    'type_evenement' => ['type' => 'string', 'description' => 'Mariage, Fiançailles, Henna, Outiya, Réception ou Événement'],
                    'date' => ['type' => 'string', 'description' => 'Date souhaitée AAAA-MM-JJ, ou chaîne vide'],
                    'invites' => ['type' => 'integer', 'description' => 'Nombre d\'invités, 0 si inconnu'],
                    'notes' => ['type' => 'string', 'description' => 'Résumé utile pour l\'équipe : services voulus, salle, questions, contraintes'],
                ], 'required' => ['nom', 'telephone', 'type_evenement', 'date', 'invites', 'notes'], 'additionalProperties' => false],
                'strict' => true,
            ],
            [
                'name' => 'passer_a_l_equipe',
                'description' => 'Arrête les réponses automatiques dans cette conversation et prévient l\'équipe, qui répondra elle-même.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'raison' => ['type' => 'string', 'description' => 'Pourquoi l\'équipe doit reprendre (une phrase)'],
                ], 'required' => ['raison'], 'additionalProperties' => false],
                'strict' => true,
            ],
        ];
    }

    private function outil(MetaConversation $conv, string $nom, array $e): string
    {
        return match ($nom) {
            'verifier_date' => $this->verifierDate((string) ($e['date'] ?? '')),
            'enregistrer_demande' => $this->enregistrerDemande($conv, $e),
            'passer_a_l_equipe' => $this->passerALEquipe($conv, (string) ($e['raison'] ?? '')),
            default => 'Outil inconnu.',
        };
    }

    public function verifierDate(string $date): string
    {
        $etat = SiteVitrine::controlerDate($date);
        if ($etat !== 'ok') {
            return match ($etat) {
                'passe' => 'Cette date est passée.',
                'loin' => 'Date trop lointaine : les réservations s\'ouvrent jusqu\'à '.SiteVitrine::MAX_ANNEES.' ans à l\'avance.',
                default => 'Date invalide : utilise le format AAAA-MM-JJ.',
            };
        }
        $creneaux = $this->site->creneaux();
        $lignes = collect($this->site->disponibilites($date))->map(function ($d) use ($creneaux) {
            $libres = collect($d['creneaux'])->filter()->keys()->map(fn ($k) => $creneaux[$k]['nom'] ?? $k)->join(', ');

            return '- '.($d['salle']->salle?->nom ?? 'Salle').' : '.($libres !== '' ? 'libre ('.$libres.')' : 'déjà réservée');
        })->join("\n");

        return 'Le '.Carbon::parse($date)->locale('fr')->isoFormat('dddd D MMMM YYYY')." (indication, à confirmer par l'équipe) :\n".$lignes;
    }

    public function enregistrerDemande(MetaConversation $conv, array $e): string
    {
        $nom = mb_substr(trim((string) ($e['nom'] ?? '')), 0, 100);
        $tel = mb_substr(trim((string) ($e['telephone'] ?? '')), 0, 40);
        if ($nom === '' || ! preg_match('/^\+?[\d\s.\-]{8,}$/', $tel)) {
            return 'Il manque le nom ou un numéro de téléphone valide : demande-les au client.';
        }
        $date = (string) ($e['date'] ?? '');
        $date = SiteVitrine::controlerDate($date) === 'ok' ? $date : null;
        $invites = (int) ($e['invites'] ?? 0);
        $type = mb_substr(trim((string) ($e['type_evenement'] ?? '')) ?: 'Événement', 0, 50);
        $notes = trim((string) ($e['notes'] ?? ''));
        $source = self::SOURCES[$conv->canal];
        $donnees = array_filter([
            'nom' => $nom, 'telephone' => $tel, 'type_evenement' => $type, 'date_souhaitee' => $date,
            'nombre_invites' => $invites > 0 ? min($invites, 5000) : null,
        ], fn ($v) => $v !== null);

        $p = $conv->prospect;
        if ($p) {
            $p->update($donnees);
        } else {
            $p = Prospect::create($donnees + ['source' => $source, 'statut' => 'nouveau', 'date_relance' => today(), 'cree_par' => 'Assistant '.$source,
                'notes' => mb_substr("Demande reçue sur $source (assistant automatique).".($notes !== '' ? "\n".$notes : ''), 0, 2000)]);
            $conv->update(['id_prospect' => $p->id]);
            app(Activite::class)->client('demande_site', "Demande $source · ".$p->nom,
                trim($type.($date ? ' le '.Carbon::parse($date)->format('d/m/Y') : '').' · '.$tel), route('crm.prospects.fiche', $p, false));
        }
        ProspectEchange::create(['id_prospect' => $p->id, 'type' => 'note', 'par' => 'Assistant '.$source,
            'texte' => mb_substr("Conversation $source : ".($notes !== '' ? $notes : 'demande enregistrée.'), 0, 2000)]);

        return "Demande enregistrée (prospect n°{$p->id}). L'équipe va rappeler le client.";
    }

    public function passerALEquipe(MetaConversation $conv, string $raison): string
    {
        $raison = mb_substr(trim($raison) ?: 'À reprendre par l\'équipe.', 0, 255);
        $conv->update(['ia_active' => false, 'raison_equipe' => $raison]);
        app(Activite::class)->client('demande_site', 'À reprendre : '.self::SOURCES[$conv->canal].' · '.($conv->nom ?: 'client'),
            $raison, route('meta.conversations', ['conversation' => $conv->id], false));

        return 'C\'est noté : l\'équipe reprend la conversation. Écris au client un court message pour dire qu\'un membre de l\'équipe va lui répondre.';
    }

    // ─────────────────────────────── Anciennes conversations ───────────────────────────────

    /**
     * Relit une conversation importée (sans répondre) : si la personne a demandé une fête à venir et a laissé son numéro,
     * sa demande est enregistrée comme prospect. Retour : « prospect », « sans_numero » ou « rien ».
     */
    public function analyser(MetaConversation $conv): string
    {
        if ($conv->id_prospect) {
            return 'rien';
        }
        $echange = $conv->messages()->where('statut', 'ok')->reorder()->orderByDesc('created_at')->orderByDesc('id')->limit(self::HISTORIQUE)->get()->reverse()
            ->map(fn ($m) => '['.$m->created_at?->format('Y-m-d').'] '.($m->auteur === 'client' ? 'Client' : 'Queen Park').' : '.$m->texte)->join("\n");
        if ($echange === '') {
            return 'rien';
        }
        $consigne = 'Voici une ancienne conversation '.self::SOURCES[$conv->canal].' entre Queen Park (salles des fêtes à Mornag, Tunisie) et '
            .($conv->nom ?: 'un client').'. Aujourd\'hui : '.today()->toDateString().".\n\n".$echange."\n\n"
            ."Le client est-il un prospect à rappeler ? « interesse » = vrai seulement s'il a demandé une date, un prix, une visite ou une salle pour une fête "
            ."qui n'est pas déjà passée (si la date est passée ou si la conversation montre que c'est réglé ou abandonné : faux).\n"
            .'Remplis les champs avec ce qui est écrit (chaîne vide ou 0 si inconnu, rien d\'inventé) ; le téléphone seulement s\'il est écrit dans la conversation ; '
            .'notes : une ou deux phrases en français pour l\'équipe (ce qu\'il veut, où en est la discussion).';
        $r = $this->appeler(
            [['type' => 'text', 'text' => 'Tu aides l\'équipe de Queen Park à retrouver les demandes de clients dans d\'anciens messages. Tu lis la derja (lettres arabes ou arabizi), le français et l\'anglais.']],
            [['role' => 'user', 'content' => $consigne]],
            [],
            ['type' => 'json_schema', 'schema' => ['type' => 'object', 'properties' => [
                'interesse' => ['type' => 'boolean'],
                'nom' => ['type' => 'string'],
                'telephone' => ['type' => 'string'],
                'type_evenement' => ['type' => 'string', 'description' => 'Mariage, Fiançailles, Henna, Outiya, Réception ou Événement'],
                'date' => ['type' => 'string', 'description' => 'AAAA-MM-JJ ou chaîne vide'],
                'invites' => ['type' => 'integer'],
                'notes' => ['type' => 'string'],
            ], 'required' => ['interesse', 'nom', 'telephone', 'type_evenement', 'date', 'invites', 'notes'], 'additionalProperties' => false]],
        );
        $d = null;
        foreach (($r->stopReason ?? null) === 'refusal' ? [] : $r->content as $b) {
            if (($b->type ?? null) === 'text' && is_array($j = json_decode($b->text, true))) {
                $d = $j;
                break;
            }
        }
        if (! $d || empty($d['interesse'])) {
            return 'rien';
        }
        $d['nom'] = trim((string) ($d['nom'] ?? '')) ?: ($conv->nom ?: 'Client '.self::SOURCES[$conv->canal]);
        $d['notes'] = 'Ancienne conversation importée. '.trim((string) ($d['notes'] ?? ''));
        $tel = trim((string) ($d['telephone'] ?? ''));
        if (! preg_match('/^\+?[\d\s.\-]{8,}$/', $tel)) {
            $conv->update(['raison_equipe' => mb_substr('Intéressé, sans numéro : '.$d['notes'], 0, 255)]);

            return 'sans_numero';
        }
        // Déjà dans le CRM avec ce numéro : on relie la conversation au prospect existant
        $chiffres = substr(preg_replace('/\D/', '', $tel), -8);
        $existant = Prospect::whereRaw("REPLACE(REPLACE(REPLACE(telephone, ' ', ''), '.', ''), '-', '') LIKE ?", ['%'.$chiffres])->first();
        if ($existant) {
            $conv->update(['id_prospect' => $existant->id]);
            ProspectEchange::create(['id_prospect' => $existant->id, 'type' => 'note', 'par' => 'Assistant '.self::SOURCES[$conv->canal],
                'texte' => mb_substr('Conversation '.self::SOURCES[$conv->canal].' retrouvée : '.$d['notes'], 0, 2000)]);

            return 'prospect';
        }
        $this->enregistrerDemande($conv, $d);

        return $conv->fresh()->id_prospect ? 'prospect' : 'rien';
    }

    // ─────────────────────────────── Commentaires ───────────────────────────────

    /**
     * Que faire d'un commentaire : répondre (réponse publique courte + message privé), ignorer, ou laisser à l'équipe.
     *
     * @return array{action: string, public: string, prive: string}
     */
    public function commentaire(string $canal, array $c): array
    {
        $consigne = 'Nouveau commentaire sur une publication '.self::SOURCES[$canal]." de Queen Park.\n"
            .'Auteur : '.($c['auteur'] ?: 'inconnu')."\nCommentaire : ".$c['texte']."\n\n"
            ."Décide :\n- « repondre » : réponse publique très courte et chaleureuse (1 phrase, sans prix ni information personnelle), et message privé qui ouvre la conversation (salue, réponds à la question si tu peux sans prix, puis demande la date et le type de fête).\n"
            ."- « ignorer » : emoji, tag d'ami, simple compliment sans question (dans ce cas, mets quand même un court merci en public et laisse le privé vide), ou spam.\n"
            ."- « equipe » : réclamation, critique, sujet sensible : public et privé vides, l'équipe répondra.\n"
            .'Écris dans la langue et l\'écriture du commentaire.';
        $r = $this->appeler(
            [['type' => 'text', 'text' => $this->connaissances(), 'cacheControl' => ['type' => 'ephemeral']]],
            [['role' => 'user', 'content' => $consigne]],
            [],
            ['type' => 'json_schema', 'schema' => ['type' => 'object', 'properties' => [
                'action' => ['type' => 'string', 'enum' => ['repondre', 'ignorer', 'equipe']],
                'public' => ['type' => 'string'],
                'prive' => ['type' => 'string'],
            ], 'required' => ['action', 'public', 'prive'], 'additionalProperties' => false]],
        );
        if (($r->stopReason ?? null) === 'refusal') {
            return ['action' => 'equipe', 'public' => '', 'prive' => ''];
        }
        foreach ($r->content as $b) {
            if (($b->type ?? null) === 'text' && is_array($d = json_decode($b->text, true))) {
                return ['action' => in_array($d['action'] ?? '', ['repondre', 'ignorer', 'equipe'], true) ? $d['action'] : 'equipe',
                    'public' => trim((string) ($d['public'] ?? '')), 'prive' => trim((string) ($d['prive'] ?? ''))];
            }
        }

        return ['action' => 'equipe', 'public' => '', 'prive' => ''];
    }
}
