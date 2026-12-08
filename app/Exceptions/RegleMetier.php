<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Une règle de gestion refuse l'opération (salle occupée, paiement trop élevé…).
 * Le message est en français et peut être montré tel quel à l'utilisateur.
 */
class RegleMetier extends RuntimeException
{
    /** @param string $champ champ du formulaire concerné (pour afficher l'erreur au bon endroit) */
    public function __construct(string $message, public readonly string $champ = 'general', public readonly ?string $motif = null)
    {
        parent::__construct($message);
    }
}
