<?php

use Illuminate\Support\Facades\Http;
use ImSuperlative\ReleaseBinary\GithubBinary;
use ImSuperlative\ReleaseBinary\Platform;

covers(GithubBinary::class);

function fakePlatform(string $os = 'Linux', string $arch = 'x86_64'): Platform
{
    $platform = Mockery::mock(Platform::class)->makePartial();
    $platform->shouldReceive('rawOs')->andReturn($os);
    $platform->shouldReceive('rawArch')->andReturn($arch);

    return $platform;
}

it('builds filename with platform suffix', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());

    expect($binary)->filename()->toBeString()->toBe('my-tool-linux-amd64');
});

it('builds filename for darwin arm64', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform('Darwin', 'arm64'));

    expect($binary)->filename()->toBeString()->toBe('my-tool-darwin-arm64');
});

it('builds github release url', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());

    expect($binary)->url()->toBeString()->toBe('https://github.com/owner/repo/releases/download/v1.0.0/my-tool-linux-amd64');
});

it('downloads binary to destination', function () {
    Http::fake([
        'github.com/*' => Http::response('binary-content'),
    ]);

    $tmpFile = tempnam(sys_get_temp_dir(), 'test');

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());
    $binary->download($tmpFile);

    expect(file_get_contents($tmpFile))->toBeString()->toBe('binary-content');

    @unlink($tmpFile);
});

it('passes verification when checksum matches', function () {
    $tmpFile = tempnam(sys_get_temp_dir(), 'test');
    file_put_contents($tmpFile, 'binary-content');
    $hash = hash_file('sha256', $tmpFile);

    Http::fake([
        'github.com/*' => Http::response("$hash  my-tool-linux-amd64"),
    ]);

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());
    $binary->verify($tmpFile);

    expect(file_exists($tmpFile))->toBeTrue();

    @unlink($tmpFile);
});

it('throws and deletes file on checksum mismatch', function () {
    $tmpFile = tempnam(sys_get_temp_dir(), 'test');
    file_put_contents($tmpFile, 'binary-content');

    Http::fake([
        'github.com/*' => Http::response('badhash  my-tool-linux-amd64'),
    ]);

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());
    $binary->verify($tmpFile);
})->throws(RuntimeException::class, 'Checksum mismatch');

it('skips verification when checksum fetch fails', function () {
    $tmpFile = tempnam(sys_get_temp_dir(), 'test');
    file_put_contents($tmpFile, 'binary-content');

    Http::fake([
        'github.com/*' => Http::response('', 404),
    ]);

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', fakePlatform());
    $binary->verify($tmpFile);

    expect(file_exists($tmpFile))->toBeTrue();

    @unlink($tmpFile);
});
