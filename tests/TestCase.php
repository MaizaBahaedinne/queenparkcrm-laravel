<?php

namespace Tests;

use App\Support\DetailsService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // listes gardées en mémoire d'un test à l'autre
        DetailsService::oublierOfficiels();
    }
}
