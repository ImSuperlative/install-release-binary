<?php

namespace ImSuperlative\ReleaseBinary;

interface BinarySource
{
    public function filename(): string;

    public function download(string $destination): void;

    public function verify(string $filePath): void;
}
