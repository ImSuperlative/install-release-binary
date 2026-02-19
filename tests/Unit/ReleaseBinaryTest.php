<?php

use ImSuperlative\ReleaseBinary\BinarySource;
use ImSuperlative\ReleaseBinary\ReleaseBinary;

covers(ReleaseBinary::class);

beforeEach(function () {
    $this->source = mock(BinarySource::class);
    $this->source->shouldReceive('sourceFilename')->andReturn('test-binary-linux-amd64');
    $this->source->shouldReceive('targetFilename')->andReturn('test-binary');
    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'binary-content');
    })->byDefault();
    $this->source->shouldReceive('verify')->byDefault();
});

afterEach(function () {
    $path = storage_path('app/test-binary');

    if (file_exists($path)) {
        unlink($path);
    }
});

it('resolves path from config', function () {
    config()?->set('release-binary.bin_path', '/tmp/binaries');

    $binary = new ReleaseBinary($this->source);

    expect($binary)->path()->toBeString()->toBe('/tmp/binaries/test-binary');
});

it('defaults path to storage_path app', function () {
    $binary = new ReleaseBinary($this->source);

    expect($binary)->path()->toBeString()->toBe(storage_path('app/test-binary'));
});

it('reports not existing when file is missing', function () {
    $binary = new ReleaseBinary($this->source);

    expect($binary)->exists()->toBeFalse();
});

it('downloads and installs binary', function () {
    $binary = new ReleaseBinary($this->source);
    $binary->install();

    expect(file_exists($binary->path()))->toBeTrue()
        ->and(file_get_contents($binary->path()))->toBeString()->toBe('binary-content')
        ->and(is_executable($binary->path()))->toBeTrue();
});

it('calls verify on source after download', function () {
    $this->source->shouldReceive('verify')->once();

    $binary = new ReleaseBinary($this->source);
    $binary->install();
});

it('re-enables verify with withVerify', function () {
    $this->source->shouldReceive('verify')->once();

    $binary = new ReleaseBinary($this->source);
    $binary->withoutVerify()->withVerify()->withForce()->install();
});

it('skips verify when withoutVerify is set', function () {
    $this->source->shouldNotReceive('verify');

    $binary = new ReleaseBinary($this->source);
    $binary->withoutVerify()->install();
});

it('skips download when binary exists and not forced', function () {
    $binary = new ReleaseBinary($this->source);
    $binary->withoutVerify()->install();

    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'new-content');
    });

    $binary->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('binary-content');
});

it('re-downloads when withForce is set', function () {
    $binary = new ReleaseBinary($this->source);
    $binary->withoutVerify()->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('binary-content');

    $this->source->shouldReceive('download')->andReturnUsing(function (string $destination) {
        file_put_contents($destination, 'new-content');
    });

    $binary->withForce()->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('new-content');
});

it('disables force with withoutForce', function () {
    $binary = new ReleaseBinary($this->source);
    $binary->withoutVerify()->install();

    $binary->withForce()->withoutForce()->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('binary-content');
});

it('falls back to config when source has no storagePath', function () {
    config()?->set('release-binary.bin_path', '/configured/path');

    $binary = new ReleaseBinary($this->source);

    expect($binary)->path()->toBe('/configured/path/test-binary');
});

it('installs via ensureExists when missing', function () {
    $binary = new ReleaseBinary($this->source);
    $binary->ensureExists();

    expect($binary)->exists()->toBeTrue();
});
