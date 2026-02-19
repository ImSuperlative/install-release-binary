<?php

use Illuminate\Contracts\Console\Kernel;
use ImSuperlative\ReleaseBinary\BinarySource;
use ImSuperlative\ReleaseBinary\ReleaseBinary;
use ImSuperlative\ReleaseBinary\Tests\Fixtures\TestInstallCommand;
use ImSuperlative\ReleaseBinary\WithBinaryInstall;

covers(WithBinaryInstall::class);

beforeEach(function () {
    $this->source = mock(BinarySource::class);
    $this->source->shouldReceive('sourceFilename')->andReturn('test-binary-linux-amd64');
    $this->source->shouldReceive('targetFilename')->andReturn('test-binary');
    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'binary-content');
    })->byDefault();
    $this->source->shouldReceive('verify')->byDefault();

    TestInstallCommand::$binary = new ReleaseBinary($this->source);

    $this->app->make(Kernel::class)
        ->registerCommand(new TestInstallCommand);
});

afterEach(function () {
    $path = storage_path('app/test-binary');

    if (file_exists($path)) {
        unlink($path);
    }

    TestInstallCommand::$binary = null;
});

it('installs binary and returns success', function () {
    $this->artisan('test:install')
        ->expectsOutputToContain('Installing binary...')
        ->expectsOutputToContain('Binary installed at:')
        ->assertSuccessful();

    expect(TestInstallCommand::$binary)->exists()->toBeTrue();
});

it('returns success when binary already exists', function () {
    TestInstallCommand::$binary->withoutVerify()->install();

    $this->artisan('test:install')
        ->expectsOutputToContain('already installed')
        ->assertSuccessful();
});

it('re-downloads with force flag', function () {
    TestInstallCommand::$binary->withoutVerify()->install();

    expect(file_get_contents(TestInstallCommand::$binary->path()))->toBe('binary-content');

    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'new-content');
    });

    $this->artisan('test:install', ['--force' => true])
        ->expectsOutputToContain('Installing binary...')
        ->assertSuccessful();

    expect(file_get_contents(TestInstallCommand::$binary->path()))->toBeString()->toBe('new-content');
});

it('returns failure when install throws RuntimeException', function () {
    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'binary-content');
    });
    $this->source->shouldReceive('verify')->andThrow(
        new RuntimeException('Checksum mismatch!')
    );

    $this->artisan('test:install')
        ->expectsOutputToContain('Checksum mismatch!')
        ->assertFailed();
});
