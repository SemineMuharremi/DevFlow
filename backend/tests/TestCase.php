<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulates the SPA's Referer/Origin header so Sanctum's
        // EnsureFrontendRequestsAreStateful treats test requests as
        // stateful (session-cookie) the same way it treats real
        // same-site SPA requests — see config/sanctum.php `stateful`.
        $this->withHeader('Referer', config('app.url'));
    }
}
