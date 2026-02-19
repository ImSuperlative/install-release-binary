<?php

namespace ImSuperlative\ReleaseBinary\Tests\Fixtures;

use Illuminate\Console\Command;
use ImSuperlative\ReleaseBinary\ReleaseBinary;
use ImSuperlative\ReleaseBinary\WithBinaryInstall;

class TestInstallCommand extends Command
{
    use WithBinaryInstall;

    protected $signature = 'test:install {--force}';

    public static ?ReleaseBinary $binary = null;

    public function handle(): int
    {
        return $this->installBinary(static::$binary);
    }
}
