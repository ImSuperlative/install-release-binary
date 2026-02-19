<?php

namespace ImSuperlative\ReleaseBinary;

use RuntimeException;

/**
 * @phpstan-require-extends \Illuminate\Console\Command
 *
 * @mixin \Illuminate\Console\Command
 *
 * @phpstan-ignore trait.unused
 */
trait WithBinaryInstall
{
    public function installBinary(ReleaseBinary $binary): int
    {
        if ($this->option('force')) {
            $binary->withForce();
        }

        if (! $this->option('force') && $binary->exists()) {
            $this->components->info('Binary already installed. Use --force to overwrite.');

            return self::SUCCESS;
        }

        $this->components->info('Installing binary...');

        try {
            $binary->install();
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Binary installed at: '.$binary->path());

        return self::SUCCESS;
    }
}
