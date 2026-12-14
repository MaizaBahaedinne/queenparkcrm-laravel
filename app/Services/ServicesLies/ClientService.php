<?php

namespace App\Services\ServicesLies;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Coordonnées du client d'un service réservé pour un client externe (limousine, troupe, artiste, photographe).
 * Un service lié à un contrat de salle n'a pas son propre client : il se modifie sur le contrat.
 */
class ClientService
{
    public const CHAMPS = ['noms_maries', 'nom_client', 'prenom_client', 'cin', 'date_delivrance', 'adresse', 'telephone', 'telephone2', 'telephone3', 'whatsapp'];

    public function __construct(private readonly Historique $historique) {}

    /**
     * @param  array<string, mixed>  $d
     *
     * @throws RegleMetier
     */
    public function modifier(Reservation $service, array $d, Utilisateur $par): void
    {
        if ($service->id_contrat_salle) {
            throw new RegleMetier('Le client de ce service est celui du contrat de salle : modifiez-le sur le contrat.');
        }
        $nouveau = collect($d)->only(self::CHAMPS)->map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v)->all();

        DB::transaction(function () use ($service, $nouveau, $par) {
            $texte = fn ($v) => $v instanceof DateTimeInterface ? $v->format('Y-m-d') : (string) $v;
            $avant = [];
            $apres = [];
            foreach ($nouveau as $champ => $valeur) {
                if ($texte($service->{$champ}) !== $texte($valeur)) {
                    $avant[] = $champ.' : '.($texte($service->{$champ}) ?: '—');
                    $apres[] = $champ.' : '.($texte($valeur) ?: '—');
                }
            }
            if (! $avant) {
                return;
            }
            $service->forceFill($nouveau)->save();
            $this->historique->noter($service, $par, 'Coordonnées du client modifiées.', $avant, $apres);
            app(Activite::class)->reservation('reservation_modifiee', $service->refresh(), $par, 'Coordonnées du client modifiées');
        });
    }
}
