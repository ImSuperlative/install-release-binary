<?php

namespace ImSuperlative\ReleaseBinary\Tests\Fixtures;

use ImSuperlative\ReleaseBinary\BinarySource;

class LocalBinary implements BinarySource
{
    public function __construct(
        protected string $path,
    ) {}

    public function filename(): string
    {
        return basename($this->path);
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
