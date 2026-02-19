<?php

namespace ImSuperlative\ReleaseBinary\Tests;

use ImSuperlative\ReleaseBinary\ReleaseBinaryServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ReleaseBinaryServiceProvider::class,
        ];
    }
}
