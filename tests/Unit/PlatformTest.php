<?php

use ImSuperlative\ReleaseBinary\Platform;

covers(Platform::class);

it('detects current platform without error', function () {
    $platform = new Platform;

    expect($platform)->isSupported()->toBeTrue()
        ->os()?->toBeString()->toBeIn(['linux', 'darwin'])
        ->arch()?->toBeString()->toBeIn(['amd64', 'arm64']);
});

it('builds suffix from os and arch', function () {
    $platform = Mockery::mock(Platform::class)->makePartial();
    $platform->shouldReceive('rawOs')->andReturn('Linux');
    $platform->shouldReceive('rawArch')->andReturn('x86_64');

    expect($platform)->suffix()->toBeString()->toBe('linux-amd64');
});

it('returns null for unsupported os', function () {
    $platform = Mockery::mock(Platform::class)->makePartial();
    $platform->shouldReceive('rawOs')->andReturn('Windows');

    expect($platform)->os()?->toBeNull()
        ->isSupported()->toBeFalse();
});

it('throws on detect when unsupported', function () {
    $platform = Mockery::mock(Platform::class)->makePartial();
    $platform->shouldReceive('rawOs')->andReturn('Windows');
    $platform->shouldReceive('rawArch')->andReturn('x86_64');

    $platform->detect();
})->throws(RuntimeException::class, 'Unsupported platform');
