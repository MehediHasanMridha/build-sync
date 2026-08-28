<?php

namespace Readymate\BuildSync\Actions;

use Illuminate\Support\Facades\File;
use Readymate\BuildSync\Support\BuildSyncState;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

class CreateBuildArchive
{
    /**
     * Package the compiled build for transfer, reusing the cached archive while
     * the build is unchanged.
     *
     * @return array{build_id: string, path: string, size: int, sha256: string, files: int}
     *
     * @throws RuntimeException When this install has no compiled build to serve.
     */
    public function handle(): array
    {
        $buildId = self::buildId();

        if ($buildId === null) {
            throw new RuntimeException(self::relativeBuildPath().'/manifest.json is missing — run "npm run build" first.');
        }

        $workspace = BuildSyncState::workspace();
        $archive = $workspace.DIRECTORY_SEPARATOR.'build-'.$buildId.'.zip';

        File::ensureDirectoryExists($workspace);

        if (! is_file($archive)) {
            $this->compress(self::buildPath(), $archive);
            $this->pruneStaleArchives($workspace, basename($archive));
        }

        return [
            'build_id' => $buildId,
            'path' => $archive,
            'size' => (int) filesize($archive),
            'sha256' => hash_file('sha256', $archive),
            'files' => $this->countEntries($archive),
        ];
    }

    /**
     * The absolute path of the directory Vite compiles into.
     */
    public static function buildPath(): string
    {
        return public_path(str_replace('/', DIRECTORY_SEPARATOR, self::relativeBuildPath()));
    }

    /**
     * The same directory as configured — for messages, where an absolute path
     * from someone else's machine means nothing.
     */
    public static function relativeBuildPath(): string
    {
        return trim(str_replace('\\', '/', (string) config('build-sync.build_path', 'build')), '/');
    }

    /**
     * Vite hashes the content of every asset into its filename and lists them
     * all in manifest.json, so the manifest's own hash identifies the whole
     * build — no need to walk hundreds of files to tell two builds apart.
     */
    public static function buildId(): ?string
    {
        $manifest = self::buildPath().DIRECTORY_SEPARATOR.'manifest.json';

        return is_file($manifest) ? hash_file('sha256', $manifest) : null;
    }

    private function compress(string $buildPath, string $archive): void
    {
        $zip = new ZipArchive;

        if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the build archive at '.$archive);
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($buildPath, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($entries as $entry) {
            if (! $entry->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($buildPath) + 1));
            $zip->addFile($entry->getPathname(), $relative);
        }

        $zip->close();
    }

    /**
     * Only the archive for the current build is worth keeping on disk.
     */
    private function pruneStaleArchives(string $directory, string $keep): void
    {
        foreach (glob($directory.DIRECTORY_SEPARATOR.'build-*.zip') ?: [] as $stale) {
            if (basename($stale) !== $keep) {
                @unlink($stale);
            }
        }
    }

    private function countEntries(string $archive): int
    {
        $zip = new ZipArchive;

        if ($zip->open($archive) !== true) {
            return 0;
        }

        $count = $zip->numFiles;
        $zip->close();

        return $count;
    }
}
