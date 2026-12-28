<?php

namespace Tests;

use App\Models\Currency;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Currencies are kept in memory for a request, which in tests would carry over between them.
        Currency::flushLoaded();
    }
}
