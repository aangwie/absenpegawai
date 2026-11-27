<?php

namespace App\Filesystem;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager as BaseFilesystemManager;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use League\Flysystem\Local\LocalFilesystemAdapter as LocalAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;

/**
 * Filesystem manager yang membuat disk lokal dengan SafeMimeTypeDetector.
 *
 * Tujuannya agar aplikasi tetap berjalan pada server tanpa ekstensi
 * `fileinfo` (error `Class "finfo" not found`).
 */
class FilesystemManager extends BaseFilesystemManager
{
    /**
     * Create an instance of the local driver.
     *
     * @param  array<string, mixed>  $config
     * @return Filesystem
     */
    public function createLocalDriver(array $config, string $name = 'local')
    {
        $visibility = PortableVisibilityConverter::fromArray(
            $config['permissions'] ?? [],
            $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE
        );

        $links = ($config['links'] ?? null) === 'skip'
            ? LocalAdapter::SKIP_LINKS
            : LocalAdapter::DISALLOW_LINKS;

        $adapter = new LocalAdapter(
            $config['root'],
            $visibility,
            $config['lock'] ?? LOCK_EX,
            $links,
            new SafeMimeTypeDetector,
        );

        return (new LocalFilesystemAdapter(
            $this->createFlysystem($adapter, $config), $adapter, $config
        ))->diskName(
            $name
        )->shouldServeSignedUrls(
            $config['serve'] ?? false,
            fn () => $this->app['url'],
        );
    }
}
