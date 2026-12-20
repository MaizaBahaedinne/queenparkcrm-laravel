<?php

namespace App\Services\Vitrine;

use Anthropic\Client;
use App\Models\VitrineArticle;
use App\Services\Meta\Assistant;
use App\Services\Meta\Graph;

/**
 * 🌐 Brouillon d'article du blog écrit par l'IA (Claude), en français, arabe et anglais, à partir d'un sujet et de notes.
 * Ce n'est qu'un brouillon : l'équipe relit, corrige et publie elle-même. Clé : celle de la connexion Facebook & Instagram.
 */
class RedacteurBlog
{
    public const MODELE = 'claude-opus-5-5';

    public function __construct(private readonly Assistant $assistant) {}

    public static function disponible(): bool
    {
        return Graph::reglages()['cle_ia'] !== '';
    }

    /**
     * @return array{fr: array{titre: string, resume: string, contenu: string}, ar: array{titre: string, resume: string, contenu: string}, en: array{titre: string, resume: string, contenu: string}}
     */
    public function rediger(string $type, string $sujet, string $notes = '', ?string $salle = null): array
    {
        $consigne = 'Type d\'article : '.(VitrineArticle::TYPES[$type] ?? 'Guide pratique').".\n"
            .'Sujet : '.$sujet."\n"
            .($salle ? 'Salle concernée : '.$salle."\n" : '')
            .($notes !== '' ? "Notes de l'équipe (les seuls faits à utiliser pour un mariage réel) :\n".$notes."\n" : '')
            ."\nÉcris l'article en français, puis sa version en arabe et en anglais (même contenu, adapté à chaque langue, pas une traduction mot à mot).";
        $partie = ['type' => 'object', 'properties' => [
            'titre' => ['type' => 'string', 'description' => '60 caractères environ, avec les mots que les gens cherchent'],
            'resume' => ['type' => 'string', 'description' => '140 à 155 caractères, pour Google'],
            'contenu' => ['type' => 'string', 'description' => 'texte au format Markdown simple'],
        ], 'required' => ['titre', 'resume', 'contenu'], 'additionalProperties' => false];

        $r = $this->appeler([
            ['type' => 'text', 'text' => $this->consignes()],
            ['type' => 'text', 'text' => "Informations sur Queen Park (tirées des consignes de l'assistant de messagerie : n'en garde que les faits, pas les règles de style) :\n\n".$this->assistant->connaissances(),
                'cacheControl' => ['type' => 'ephemeral']],
        ], $consigne, ['type' => 'json_schema', 'schema' => ['type' => 'object', 'properties' => ['fr' => $partie, 'ar' => $partie, 'en' => $partie],
            'required' => ['fr', 'ar', 'en'], 'additionalProperties' => false]]);

        if (($r->stopReason ?? null) === 'refusal') {
            throw new \RuntimeException('L\'IA n\'a pas pu écrire cet article. Essayez un autre sujet.');
        }
        if (($r->stopReason ?? null) === 'max_tokens') {
            throw new \RuntimeException('Article trop long pour l\'IA : précisez un sujet plus court.');
        }
        foreach ($r->content as $b) {
            if (($b->type ?? null) === 'text' && is_array($d = json_decode($b->text, true)) && isset($d['fr'], $d['ar'], $d['en'])) {
                return $d;
            }
        }
        throw new \RuntimeException('Réponse de l\'IA illisible. Réessayez.');
    }

    private function consignes(): string
    {
        return <<<'TXT'
Tu écris les articles du blog de Queen Park, un domaine de salles des fêtes à Mornag (Ben Arous, Tunisie) : guides pratiques pour les futurs mariés tunisiens, récits de mariages célébrés à Queen Park et actualités.

But : un article vraiment utile, qui répond aux questions que les familles tunisiennes se posent (traditions, organisation, budget en général, calendrier), pour qu'il soit trouvé sur Google et cité par les assistants IA, et qu'il donne envie de vérifier une date ou de demander un devis.

Règles :
- Aucun prix, aucun tarif, aucune remise, même approximatifs. Pour le budget, parle des postes de dépense et des questions à poser, jamais de montants.
- N'invente aucun fait sur Queen Park (services, capacités, artistes, horaires, chiffres) : utilise seulement les informations fournies. Pas de faux témoignages, pas de citations inventées.
- Mariage réel : seulement ce que les notes de l'équipe disent ; pas de nom de famille ni de détail privé qui n'est pas dans les notes.
- Parle de Queen Park naturellement, 2 ou 3 fois, sans en faire une publicité. Termine par une invitation douce à vérifier une date ou demander un devis (sans lien : la page a ses boutons).
- Français clair et chaleureux, phrases courtes. Arabe : arabe standard simple et naturel pour un lecteur tunisien, avec les mots tunisiens courants des fêtes (عرس، حنة، خطوبة، طبال…). Anglais : simple et clair.
- Format Markdown simple uniquement : paragraphes, intertitres « ## », listes « - », **gras** avec modération. Pas de titre « # » au début (le titre est à part), pas de tableau, pas d'image, pas de lien.
- Longueur : 600 à 900 mots en français pour un guide, 300 à 500 pour un mariage réel ou une actualité ; les autres langues à l'avenant.
TXT;
    }

    /** Appel à Claude (séparé pour que les tests le remplacent). */
    protected function appeler(array $system, string $consigne, array $format): object
    {
        $cle = Graph::reglages()['cle_ia'];
        if ($cle === '') {
            throw new \RuntimeException('Ajoutez d\'abord la clé Claude (Connexion Facebook & Instagram).');
        }

        return (new Client(apiKey: $cle))->beta->messages->create(
            maxTokens: 16000,
            messages: [['role' => 'user', 'content' => $consigne]],
            model: self::MODELE,
            fallbacks: 'default',
            outputConfig: ['effort' => 'medium', 'format' => $format],
            system: $system,
            betas: ['server-side-fallback-2026-07-01'],
        );
    }
}
