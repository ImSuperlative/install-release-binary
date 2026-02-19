<?php

namespace ImSuperlative\ReleaseBinary;

use RuntimeException;
use Throwable;

class Platform
{
    private const array OS_MAP = [
        'Linux' => 'linux',
        'Darwin' => 'darwin',
    ];

    private const array ARCH_MAP = [
        'x86_64' => 'amd64',
        'amd64' => 'amd64',
        'aarch64' => 'arm64',
        'arm64' => 'arm64',
    ];

    public function isSupported(): bool
    {
        return $this->os() !== null && $this->arch() !== null;
    }

    /**
     * @return array{0: string, 1: string}
     *
     * @throws Throwable
     */
    public function detect(): array
    {
        throw_unless($this->isSupported(), RuntimeException::class, 'Unsupported platform: '.$this->rawOs().'/'.$this->rawArch());

        return [$this->os(), $this->arch()];
    }

    public function os(): ?string
    {
        return self::OS_MAP[$this->rawOs()] ?? null;
    }

    public function arch(): ?string
    {
        return self::ARCH_MAP[$this->rawArch()] ?? null;
    }

    public function rawOs(): string
    {
        return php_uname('s');
    }

    public function rawArch(): string
    {
        return php_uname('m');
    }

    /** @throws Throwable */
    public function suffix(): string
    {
        [$os, $arch] = $this->detect();

        return "$os-$arch";
    }
}
