<?php

namespace ImSuperlative\ReleaseBinary;

interface BinarySource
{
    public function sourceFilename(): string;

    public function targetFilename(): string;

    public function download(string $destination): void;

    public function verify(string $filePath): void;
}
