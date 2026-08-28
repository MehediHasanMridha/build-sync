<?php

namespace Readymate\BuildSync\Actions;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Readymate\BuildSync\Support\BuildSyncState;
use RuntimeException;
use ZipArchive;

class SyncBuildFromBase
{
    /**
     * Replace the local compiled build with the one from the base install.
     *
     * The whole build travels as one zip rather than hundreds of individual
     * requests, which shared hosting will not survive, and it is unpacked to a
     * staging directory first — swapping only once it is complete, so visitors
     * never meet a manifest whose chunks have not landed yet.
     *
     * The base URL is passed in by the caller — the UI reads it off the request
     * — so one install can be pointed at any base on demand.
     *
     * @param  string|null  $token  Overrides the configured shared token for this call.
     * @param  bool  $force  Reinstall even when the base reports the build already here.
     * @return array{success: bool, changed: bool, base_url: string, build_id: ?string, files: int, size: int, message: string}
     */
    public function handle(string $baseUrl, ?string $token = null, bool $force = false): array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');

        try {
            $manifest = $this->request($token)
                ->timeout((int) config('build-sync.timeout', 30))
                ->acceptJson()
                ->get($baseUrl.'/'.$this->path('manifest_path', 'api/build-manifest'));
        } catch (\Exception $e) {
            return $this->failure($baseUrl, 'Could not reach the base install: '.$e->getMessage());
        }

        if ($manifest->status() === 401 || $manifest->status() === 403) {
            return $this->failure($baseUrl, 'The base install rejected the sync token. Both installs must share the same BUILD_SYNC_TOKEN.');
        }

        if (! $manifest->successful()) {
            return $this->failure($baseUrl, 'Failed to read the base build manifest. Status: '.$manifest->status());
        }

        $buildId = (string) $manifest->json('build_id', '');

        if ($buildId === '') {
            return $this->failure($baseUrl, 'The base install did not report a build id — it may have no compiled build.');
        }

        if (! $force && $this->alreadyInstalled($buildId)) {
            return [
                'success' => true,
                'changed' => false,
                'base_url' => $baseUrl,
                'build_id' => $buildId,
                'files' => 0,
                'size' => 0,
                'message' => 'Build already matches the base install — nothing to download.',
            ];
        }

        $workspace = BuildSyncState::workspace();
        $download = $workspace.DIRECTORY_SEPARATOR.'incoming.zip';
        $staging = CreateBuildArchive::buildPath().'_incoming';

        File::ensureDirectoryExists($workspace);

        try {
            $size = $this->download($baseUrl.'/'.$this->path('archive_path', 'api/build-archive'), $download, $token);
            $files = $this->extract($download, $staging);

            if (! is_file($staging.DIRECTORY_SEPARATOR.'manifest.json')) {
                throw new RuntimeException('The downloaded archive has no manifest.json — refusing to install it.');
            }

            $this->swapIntoPlace($staging);
        } catch (\Exception $e) {
            File::deleteDirectory($staging);
            @unlink($download);

            return $this->failure($baseUrl, $e->getMessage());
        }

        @unlink($download);

        BuildSyncState::put([
            'last_synced_id' => $buildId,
            'last_synced_at' => now()->toIso8601String(),
            'last_base_url' => $baseUrl,
        ]);

        return [
            'success' => true,
            'changed' => true,
            'base_url' => $baseUrl,
            'build_id' => $buildId,
            'files' => $files,
            'size' => $size,
            'message' => "Build synced: {$files} file(s), ".self::humanSize($size).' installed into '.CreateBuildArchive::relativeBuildPath().'.',
        ];
    }

    /**
     * A remembered build id only counts while the build it describes is still
     * on disk — a wiped public directory must pull again.
     */
    private function alreadyInstalled(string $buildId): bool
    {
        return $buildId === BuildSyncState::get('last_synced_id')
            && CreateBuildArchive::buildId() !== null;
    }

    private function request(?string $token): PendingRequest
    {
        return Http::withHeaders($this->authHeaders($token))
            ->withOptions(['verify' => (bool) config('build-sync.verify_ssl', true)]);
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(?string $token): array
    {
        $token = $token !== null && $token !== '' ? $token : (string) config('build-sync.token', '');

        if ($token === '') {
            return [];
        }

        return [(string) config('build-sync.token_header', 'X-Sync-Token') => $token];
    }

    private function path(string $key, string $default): string
    {
        return ltrim((string) config('build-sync.build.'.$key, $default), '/');
    }

    /**
     * Stream to disk rather than into memory — the archive is far larger than a
     * shared host's memory limit will tolerate.
     */
    private function download(string $url, string $destination, ?string $token): int
    {
        $response = $this->request($token)
            ->timeout((int) config('build-sync.download_timeout', 600))
            ->sink($destination)
            ->get($url);

        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('The base install rejected the sync token when downloading the archive.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Failed to download the build archive. Status: '.$response->status());
        }

        if (! is_file($destination) || filesize($destination) === 0) {
            throw new RuntimeException('The downloaded build archive is empty.');
        }

        $expected = $response->header('X-Archive-Sha256');

        if ($expected && ! hash_equals($expected, hash_file('sha256', $destination))) {
            throw new RuntimeException('The downloaded archive is corrupt — checksum does not match the base install.');
        }

        return (int) filesize($destination);
    }

    private function extract(string $archive, string $destination): int
    {
        $zip = new ZipArchive;

        if ($zip->open($archive) !== true) {
            throw new RuntimeException('The downloaded archive could not be opened.');
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            // A zip from an untrusted base could otherwise write outside the
            // staging directory entirely.
            if ($name === false || str_starts_with($name, '/') || str_contains($name, '..') || preg_match('/^[a-zA-Z]:/', $name)) {
                $zip->close();

                throw new RuntimeException('The archive contains an unsafe path: '.$name);
            }
        }

        $files = $zip->numFiles;

        File::deleteDirectory($destination);
        File::ensureDirectoryExists($destination);

        if (! $zip->extractTo($destination)) {
            $zip->close();

            throw new RuntimeException('The archive could not be extracted to '.$destination);
        }

        $zip->close();

        return $files;
    }

    /**
     * Two renames instead of an in-place copy, so the live directory is only
     * ever the old build or the new one — never a half-written mixture.
     */
    private function swapIntoPlace(string $staging): void
    {
        $live = CreateBuildArchive::buildPath();
        $previous = $live.'_previous';

        File::deleteDirectory($previous);

        $canRollBack = false;

        if (is_dir($live)) {
            // Preferred: keep the old build aside so a failed swap can roll back.
            // A file watcher can hold a handle on a directory that still allows
            // its contents to be removed, so deleting it is the fallback.
            $canRollBack = $this->rename($live, $previous);

            if (! $canRollBack && ! File::deleteDirectory($live)) {
                throw new RuntimeException('Could not replace the current build — check permissions on '.CreateBuildArchive::relativeBuildPath().'.');
            }
        }

        if ($this->rename($staging, $live)) {
            File::deleteDirectory($previous);

            return;
        }

        if ($canRollBack) {
            $this->rename($previous, $live);

            throw new RuntimeException('Could not move the new build into place — the previous build was restored.');
        }

        // Nothing to roll back to, so copy the staged build in rather than
        // leaving the site with no build at all.
        if (! File::copyDirectory($staging, $live)) {
            throw new RuntimeException('Could not install the new build into '.CreateBuildArchive::relativeBuildPath().'.');
        }

        File::deleteDirectory($staging);
    }

    /**
     * Windows virus scanners and file indexers briefly hold handles on
     * freshly-written files, which makes an immediate directory rename fail with
     * "Access is denied". A short bounded retry rides that out; on Linux the
     * first attempt succeeds and the loop costs nothing.
     */
    private function rename(string $from, string $to): bool
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (@rename($from, $to)) {
                return true;
            }

            usleep(200_000);
            clearstatcache();
        }

        return false;
    }

    public static function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $bytes > 0 ? (int) floor(log($bytes, 1024)) : 0;
        $power = min($power, count($units) - 1);

        return round($bytes / (1024 ** $power), 1).' '.$units[$power];
    }

    /**
     * @return array{success: bool, changed: bool, base_url: string, build_id: ?string, files: int, size: int, message: string}
     */
    private function failure(string $baseUrl, string $message): array
    {
        return [
            'success' => false,
            'changed' => false,
            'base_url' => $baseUrl,
            'build_id' => null,
            'files' => 0,
            'size' => 0,
            'message' => $message,
        ];
    }
}
