<?php

namespace Readymate\BuildSync\Support;

use Illuminate\Support\Facades\File;

/**
 * What this install remembers about its last pull.
 *
 * A JSON file rather than a table: the package must install into a project
 * whose database has not been migrated yet — front-end sync is often the first
 * thing run on a fresh deploy — and a missing or corrupt record only costs one
 * redundant download.
 */
class BuildSyncState
{
    /**
     * The directory archives, downloads and this record live in.
     */
    public static function workspace(): string
    {
        return storage_path(trim((string) config('build-sync.workspace', 'app/build-sync'), '/\\'));
    }

    public static function path(): string
    {
        return self::workspace().DIRECTORY_SEPARATOR.'state.json';
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $path = self::path();

        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        File::ensureDirectoryExists(self::workspace());

        file_put_contents(
            self::path(),
            json_encode([...self::all(), ...$values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
