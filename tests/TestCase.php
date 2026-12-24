<?php

namespace Tests;

use App\Support\AndroidRelease;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withHeader(AndroidRelease::HEADER, (string) AndroidRelease::LATEST_VERSION_CODE);
    }
}
