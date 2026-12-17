<?php

namespace Tests\Unit;

use App\Services\Reprise\ImportAncienneBase;
use App\Support\Tunisie;
use Tests\TestCase;

class TunisieAdresseTest extends TestCase
{
    public function test_gouvernorat_separe_de_l_adresse(): void
    {
        $this->assertSame(['adresse' => '12 Rue Habib 4000', 'wilaya' => 'Sousse'], Tunisie::separerAdresse('12 Rue Habib Sousse 4000'));
        $this->assertSame(['adresse' => '5 rue de Sfax', 'wilaya' => 'Ariana'], Tunisie::separerAdresse('5 rue de Sfax, Ariana'));
        $this->assertSame(['adresse' => null, 'wilaya' => 'Le Kef'], Tunisie::separerAdresse('Kef'));
        $this->assertSame(['adresse' => '3 rue X', 'wilaya' => 'La Manouba'], Tunisie::separerAdresse('3 rue X Manouba'));
        $this->assertSame(['adresse' => '1 rue Y', 'wilaya' => 'Gabès'], Tunisie::separerAdresse('1 rue Y Gabes'));
        $this->assertSame(['adresse' => '2 rue Z La Marsa', 'wilaya' => 'Tunis'], Tunisie::separerAdresse('2 rue Z La Marsa'));
        $this->assertSame(['adresse' => 'Cité Ennasr 2 Tunisie', 'wilaya' => 'Ariana'], Tunisie::separerAdresse('Cité Ennasr 2 Tunisie'));
        $this->assertSame(['adresse' => '9 rue inconnue', 'wilaya' => null], Tunisie::separerAdresse('9 rue inconnue'));
        $this->assertSame(['adresse' => null, 'wilaya' => null], Tunisie::separerAdresse(null));
    }

    public function test_types_de_l_ancienne_liste(): void
    {
        foreach (['Marriage' => 'Mariage', "\tMariage\t" => 'Mariage', 'Outya' => 'Outiya', "\tHena\t" => 'Henna', 'Finacailles' => 'Fiançailles',
            "\tFianncaille\t" => 'Fiançailles', 'Congret' => 'Événement', 'Team Building' => 'Événement', '' => 'Événement'] as $ancien => $nouveau) {
            $this->assertSame($nouveau, ImportAncienneBase::evenement($ancien), $ancien);
        }
    }
}
