<?php

namespace Tests\Concerns;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\CodesConnexion;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Facades\Hash;

/** Comptes de l'espace client (par numéro) et codes de connexion lisibles dans les tests. */
trait EspaceClientTests
{
    /** Codes « envoyés » : [téléphone, code]. */
    protected ?\ArrayObject $codesEnvoyes = null;

    protected function compte(Reservation|string $source, string $motDePasse = 'secret123'): EspaceClient
    {
        $tel = $source instanceof Reservation ? ContratsClient::normaliser($source->telephone) : $source;

        return EspaceClient::firstOrCreate(['telephone' => $tel], ['mot_de_passe' => Hash::make($motDePasse)]);
    }

    protected function capturerCodes(): void
    {
        $codes = $this->codesEnvoyes = new \ArrayObject;
        $this->app->bind(CodesConnexion::class, fn () => new class($codes) extends CodesConnexion
        {
            public function __construct(private \ArrayObject $codes) {}

            protected function transmettre(string $telephone, string $code): ?string
            {
                $this->codes->append([$telephone, $code]);

                return 'whatsapp';
            }
        });
    }

    protected function dernierCode(): string
    {
        $codes = $this->codesEnvoyes->getArrayCopy();

        return end($codes)[1];
    }
}
