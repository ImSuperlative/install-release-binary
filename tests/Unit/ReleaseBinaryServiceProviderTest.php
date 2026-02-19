<?php

use ImSuperlative\ReleaseBinary\ReleaseBinaryServiceProvider;

covers(ReleaseBinaryServiceProvider::class);

it('merges config', function () {
    expect(config('release-binary'))->toBeArray()
        ->toHaveKey('bin_path');
});

it('defaults bin_path to null', function () {
    expect(config('release-binary.bin_path'))->toBeNull();
});
