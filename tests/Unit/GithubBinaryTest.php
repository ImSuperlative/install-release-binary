<?php

use Illuminate\Support\Facades\Http;
use ImSuperlative\ReleaseBinary\GithubBinary;
use ImSuperlative\ReleaseBinary\Platform;

covers(GithubBinary::class);

beforeEach(function () {
    $this->platform = mock(Platform::class)->makePartial();
    $this->platform->shouldReceive('rawOs')->andReturn('Linux');
    $this->platform->shouldReceive('rawArch')->andReturn('x86_64');
});

it('builds source filename with platform suffix', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);

    expect($binary)->sourceFilename()->toBeString()->toBe('my-tool-linux-amd64');
});

it('builds source filename for darwin arm64', function () {
    $platform = mock(Platform::class)->makePartial();
    $platform->shouldReceive('rawOs')->andReturn('Darwin');
    $platform->shouldReceive('rawArch')->andReturn('arm64');

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $platform);

    expect($binary)->sourceFilename()->toBeString()->toBe('my-tool-darwin-arm64');
});

it('builds target filename without platform suffix', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);

    expect($binary)->targetFilename()->toBeString()->toBe('my-tool');
});

it('builds github release url', function () {
    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);

    expect($binary)->url()->toBeString()->toBe('https://github.com/owner/repo/releases/download/v1.0.0/my-tool-linux-amd64');
});

it('downloads binary to destination', function () {
    Http::fake([
        'github.com/*' => Http::response('binary-content'),
    ]);

    $tmpFile = tempnam(sys_get_temp_dir(), 'test');

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);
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

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);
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

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);
    $binary->verify($tmpFile);
})->throws(RuntimeException::class, 'Checksum mismatch');

it('skips verification when checksum fetch fails', function () {
    $tmpFile = tempnam(sys_get_temp_dir(), 'test');
    file_put_contents($tmpFile, 'binary-content');

    Http::fake([
        'github.com/*' => Http::response('', 404),
    ]);

    $binary = new GithubBinary('owner/repo', 'v1.0.0', 'my-tool', $this->platform);
    $binary->verify($tmpFile);

    expect(file_exists($tmpFile))->toBeTrue();

    @unlink($tmpFile);
});
