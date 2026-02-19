# Install Release Binary

Download and install release binaries in Laravel.

## Install

```bash
composer require imsuperlative/install-release-binary
```

## Usage

Create a class for each binary and bind it in a service provider:

```php
class Ffmpeg extends ReleaseBinary {}
```

```php
// AppServiceProvider
$this->app->bind(Ffmpeg::class, fn () => new ReleaseBinary(
    new GithubBinary('btbn/ffmpeg-builds', 'v7.1', 'ffmpeg'),
));
```

Then use it anywhere. `ensureExists()` downloads and installs the binary if it's missing:

```php
app(Ffmpeg::class)->ensureExists();
app(Ffmpeg::class)->path(); // storage/app/ffmpeg-linux-amd64
```

## Artisan Command

Use the `WithBinaryInstall` trait to cut down on boilerplate. Add `{--force}` to your signature and call `installBinary()`:

```php
use Illuminate\Console\Command;
use ImSuperlative\ReleaseBinary\WithBinaryInstall;

class FfmpegInstallCommand extends Command
{
    use WithBinaryInstall;

    protected $signature = 'ffmpeg:install {--force}';

    public function handle(Ffmpeg $ffmpeg): int
    {
        return $this->installBinary($ffmpeg);
    }
}
```

Or without a dedicated class:

```php
class FfmpegInstallCommand extends Command
{
    use WithBinaryInstall;

    protected $signature = 'ffmpeg:install {--force}';

    public function handle(): int
    {
        return $this->installBinary(new ReleaseBinary(
            new GithubBinary('btbn/ffmpeg-builds', 'v7.1', 'ffmpeg'),
        ));
    }
}
```

## Config

Publish the config to change the install path:

```bash
php artisan vendor:publish --tag=release-binary-config
```

```php
// config/release-binary.php
return [
    'bin_path' => null, // defaults to storage_path('app')
];
```

## Custom Sources

Implement `BinarySource` to support non-GitHub sources:

```php
use ImSuperlative\ReleaseBinary\BinarySource;

class S3Binary implements BinarySource
{
    public function filename(): string { /* ... */ }
    public function download(string $destination): void { /* ... */ }
    public function verify(string $filePath): void { /* ... */ }
}
```
