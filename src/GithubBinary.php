<?php

namespace ImSuperlative\ReleaseBinary;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GithubBinary implements BinarySource
{
    public function __construct(
        protected string $repo,
        protected string $version,
        protected string $binaryName,
        protected Platform $platform = new Platform,
    ) {}

    public function sourceFilename(): string
    {
        return sprintf('%s-%s', $this->binaryName, $this->platform->suffix());
    }

    public function targetFilename(): string
    {
        return $this->binaryName;
    }

    public function url(): string
    {
        return sprintf(
            'https://github.com/%s/releases/download/%s/%s',
            $this->repo,
            $this->version,
            $this->sourceFilename(),
        );
    }

    public function download(string $destination): void
    {
        $response = Http::connectTimeout(10)->timeout(60)->throw()->get($this->url());

        file_put_contents($destination, $response->body());
    }

    public function verify(string $filePath): void
    {
        $checksumUrl = $this->url().'.sha256';
        $response = Http::timeout(10)->get($checksumUrl);

        if ($response->failed()) {
            return;
        }

        $expectedHash = trim(explode(' ', trim($response->body()))[0]);
        $actualHash = hash_file('sha256', $filePath);

        if (! hash_equals($expectedHash, $actualHash)) {
            @unlink($filePath);

            throw new RuntimeException(sprintf('Checksum mismatch! Expected %s, got %s', $expectedHash, $actualHash));
        }
    }
}
