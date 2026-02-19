<?php

namespace ImSuperlative\ReleaseBinary\Tests\Fixtures;

use ImSuperlative\ReleaseBinary\BinarySource;

class LocalBinary implements BinarySource
{
    public function __construct(
        protected string $path,
        protected string $name = 'local-binary',
        protected ?string $storagePath = null,
    ) {}

    public function storagePath(): ?string
    {
        return $this->storagePath;
    }

    public function sourceFilename(): string
    {
        return basename($this->path);
    }

    public function targetFilename(): string
    {
        return $this->name;
    }

    public function download(string $destination): void
    {
        copy($this->path, $destination);
    }

    public function verify(string $filePath): void
    {
        //
    }
}
