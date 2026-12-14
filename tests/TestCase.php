<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // HTTP tests check what the server sends, not the built
        // JavaScript, so they should not need `npm run build`.
        $this->withoutVite();
    }
}
