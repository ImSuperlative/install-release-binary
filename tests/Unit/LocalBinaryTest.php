<?php

use ImSuperlative\ReleaseBinary\ReleaseBinary;
use ImSuperlative\ReleaseBinary\Tests\Fixtures\LocalBinary;

beforeEach(function () {
    $this->sourceFile = tempnam(sys_get_temp_dir(), 'local-bin');
    file_put_contents($this->sourceFile, 'local-binary-content');
});

afterEach(function () {
    @unlink($this->sourceFile);

    $path = storage_path('app/local-binary');

    if (file_exists($path)) {
        unlink($path);
    }
});

it('stores binary using target filename', function () {
    $source = new LocalBinary($this->sourceFile);
    $binary = new ReleaseBinary($source);

    expect($binary)->path()->toEndWith('/local-binary');
});

it('installs a local binary', function () {
    $source = new LocalBinary($this->sourceFile);
    $binary = new ReleaseBinary($source);

    $binary->install();

    expect($binary)->exists()->toBeTrue()
        ->and(file_get_contents($binary->path()))->toBeString()->toBe('local-binary-content');
});

it('skips install when binary exists', function () {
    $source = new LocalBinary($this->sourceFile);
    $binary = new ReleaseBinary($source);

    $binary->install();

    file_put_contents($this->sourceFile, 'updated-content');

    $binary->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('local-binary-content');
});

it('force reinstalls local binary', function () {
    $source = new LocalBinary($this->sourceFile);
    $binary = new ReleaseBinary($source);

    $binary->install();

    file_put_contents($this->sourceFile, 'updated-content');

    $binary->withForce()->install();

    expect(file_get_contents($binary->path()))->toBeString()->toBe('updated-content');
});

it('uses storagePath from source when defined', function () {
    $source = new LocalBinary($this->sourceFile, storagePath: '/custom/bin');
    $binary = new ReleaseBinary($source);

    expect($binary)->path()->toBe('/custom/bin/local-binary');
});

it('deletes binary when verification fails', function () {
    $source = mock(LocalBinary::class, [$this->sourceFile])->makePartial();
    $source->shouldReceive('verify')->andThrow(
        new RuntimeException('Verification failed')
    );

    $binary = new ReleaseBinary($source);

    expect(fn () => $binary->install())->toThrow(RuntimeException::class, 'Verification failed')
        ->and($binary->exists())->toBeFalse();
});
