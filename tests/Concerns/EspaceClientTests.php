<?php

namespace Tests\Concerns;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;

/** Comptes de l'espace client (un par numéro, avec son code d'accès) dans les tests. */
trait EspaceClientTests
{
    protected function compte(Reservation|string $source): EspaceClient
    {
        $tel = $source instanceof Reservation ? ContratsClient::normaliser($source->telephone) : $source;

        return EspaceClient::pourTelephone($tel);
    }
}
