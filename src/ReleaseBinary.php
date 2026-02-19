<?php

namespace ImSuperlative\ReleaseBinary;

use RuntimeException;

class ReleaseBinary
{
    protected bool $verify = true;

    protected bool $force = false;

    public function __construct(
        protected BinarySource $source,
    ) {}

    public function withVerify(): static
    {
        $this->verify = true;

        return $this;
    }

    public function withoutVerify(): static
    {
        $this->verify = false;

        return $this;
    }

    public function withForce(): static
    {
        $this->force = true;

        return $this;
    }

    public function withoutForce(): static
    {
        $this->force = false;

        return $this;
    }

    public function exists(): bool
    {
        return is_file($this->path()) && is_executable($this->path());
    }

    public function ensureExists(): void
    {
        if (! $this->exists()) {
            $this->install();
        }

        throw_unless(
            $this->exists(),
            RuntimeException::class,
            sprintf('%s binary not found at %s.', $this->source->targetFilename(), $this->path()),
        );
    }

    public function install(): void
    {
        if (! $this->shouldForce() && $this->exists()) {
            return;
        }

        $this->ensureDirectory();
        $this->source->download($this->path());

        if ($this->shouldVerify()) {
            $this->source->verify($this->path());
        }

        $this->makeExecutable();
    }

    public function path(): string
    {
        return $this->basePath().'/'.$this->source->targetFilename();
    }

    protected function basePath(): string
    {
        $sourcePath = method_exists($this->source, 'storagePath') ? $this->source->storagePath() : null;

        return $sourcePath ?? config('release-binary.bin_path') ?? storage_path('app');
    }

    protected function shouldForce(): bool
    {
        return $this->force;
    }

    protected function shouldVerify(): bool
    {
        return $this->verify;
    }

    private function ensureDirectory(): void
    {
        $dir = dirname($this->path());

        throw_if(
            ! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir),
            RuntimeException::class,
            sprintf('Directory "%s" was not created', $dir),
        );
    }

    private function makeExecutable(): void
    {
        chmod($this->path(), 0755);
    }
}
