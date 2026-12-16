<?php

namespace App\Services\Email;

use App\Models\Prospect;
use App\Models\Reservation;
use App\Services\WhatsApp\Notifications;
use Illuminate\Support\Facades\DB;

/**
 * Modèles d'e-mails (table email_modeles) : sujet et message avec des {variables},
 * remplies avec le contrat ou le prospect choisi dans « Écrire un e-mail ».
 * Une variable sans valeur (ex. {salle} pour un prospect) reste écrite : on la voit et on la corrige avant d'envoyer.
 */
class ModelesEmail
{
    public const VARIABLES = ['client' => 'nom du client', 'maries' => 'noms des mariés', 'date' => "date de l'événement", 'salle' => 'salle',
        'total' => 'total du contrat', 'avance' => 'déjà payé', 'reste' => 'reste à payer'];

    /** @return array{0: string, 1: string} [sujet, message] remplis */
    public static function remplir(object $modele, ?Reservation $contrat = null, ?Prospect $prospect = null): array
    {
        $v = $contrat ? self::varsContrat($contrat) : ($prospect ? self::varsProspect($prospect) : []);
        $r = collect($v)->filter(fn ($x) => $x !== null && $x !== '')->mapWithKeys(fn ($x, $k) => ['{'.$k.'}' => (string) $x])->all();

        return [strtr((string) $modele->sujet, $r), strtr((string) $modele->message, $r)];
    }

    private static function varsContrat(Reservation $c): array
    {
        // Totaux du contrat entier : la salle et ses services liés, sans les annulés
        $t = DB::table('reservations')->where(fn ($q) => $q->where('id', $c->id)->orWhere('id_contrat_salle', $c->id))
            ->whereRaw("COALESCE(statut, '') NOT LIKE 'annul%'")
            ->selectRaw('COALESCE(SUM(prix_total), 0) AS total, COALESCE(SUM(avance), 0) AS avance')->first();
        $nom = Notifications::nomClient($c->getAttributes());

        return [
            'client' => $nom, 'maries' => $c->noms_maries ?: $nom, 'date' => $c->date_reservation?->format('d/m/Y'), 'salle' => $c->salle?->nom,
            'total' => Notifications::montant($t->total), 'avance' => Notifications::montant($t->avance),
            'reste' => Notifications::montant(max(0, round((float) $t->total - (float) $t->avance, 3))),
        ];
    }

    private static function varsProspect(Prospect $p): array
    {
        return ['client' => $p->nomComplet(), 'maries' => $p->nomComplet(), 'date' => $p->date_souhaitee?->format('d/m/Y')];
    }
}
