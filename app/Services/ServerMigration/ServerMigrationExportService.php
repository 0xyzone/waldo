<?php

namespace App\Services\ServerMigration;

use App\Services\ChangelogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class ServerMigrationExportService
{
    /**
     * Tables never copied as live business state (ephemeral locks/queues/cache).
     *
     * @var list<string>
     */
    public const ALWAYS_SKIP_TABLES = [
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    /**
     * @return list<string>
     */
    public function getSkippedTables(bool $includeSessions = true): array
    {
        $skipped = self::ALWAYS_SKIP_TABLES;

        if (! $includeSessions) {
            $skipped[] = 'sessions';
        }

        return $skipped;
    }

    /**
     * Generate a complete read-only manifest of database tables, schema parity, and files.
     *
     * @return array<string, mixed>
     */
    public function getManifest(bool $includeSessions = true, bool $includeFiles = true): array
    {
        $skipped = $this->getSkippedTables($includeSessions);
        $tables = $this->inspectTables($skipped, $includeSessions);
        $files = $includeFiles ? $this->inspectFiles() : [];

        $migrations = [];
        if (Schema::hasTable('migrations')) {
            $migrations = DB::table('migrations')
                ->orderBy('id')
                ->pluck('migration')
                ->map(fn ($v): string => (string) $v)
                ->values()
                ->all();
        }

        $totalRows = 0;
        $totalDbBytes = 0;
        foreach ($tables as $t) {
            $totalRows += (int) $t['row_count'];
            $totalDbBytes += (int) $t['data_bytes'];
        }

        $totalFileBytes = 0;
        foreach ($files as $f) {
            $totalFileBytes += (int) $f['size'];
        }

        return [
            'protocol' => 1,
            'generated_at' => now()->toIso8601String(),
            'app' => [
                'name' => (string) config('app.name'),
                'version' => ChangelogService::getCurrentVersion(),
                'laravel_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'env' => (string) config('app.env'),
                'url' => (string) config('app.url'),
            ],
            'parity' => [
                'app_key_fingerprint' => hash_hmac('sha256', 'waldo-app-key-parity-v1', (string) config('app.key')),
                'db_driver' => (string) config('database.default'),
                'session_driver' => (string) config('session.driver'),
                'cache_store' => (string) config('cache.default'),
                'queue_connection' => (string) config('queue.default'),
                'broadcast_connection' => (string) config('broadcasting.default'),
                'has_reverb' => filled(config('reverb.apps.apps.0.key')),
                'has_ntfy' => filled(env('NTFY_TOPIC')),
                'has_vapid' => filled(config('webpush.vapid.public_key')),
                'has_google_credentials' => is_file(storage_path('app/google/credentials.json')),
                'has_public_storage_link' => is_link(public_path('storage')) || is_dir(public_path('storage')),
            ],
            'include_sessions' => $includeSessions,
            'include_files' => $includeFiles,
            'migrations' => $migrations,
            'tables' => $tables,
            'files' => $files,
            'totals' => [
                'tables' => count($tables),
                'rows' => $totalRows,
                'db_bytes' => $totalDbBytes,
                'files' => count($files),
                'file_bytes' => $totalFileBytes,
            ],
        ];
    }

    /**
     * Export a single chunk of rows for the specified base table using deterministic ordering.
     *
     * @return array<string, mixed>
     */
    public function exportTableChunk(
        string $table,
        ?string $afterPk = null,
        int $offset = 0,
        int $limit = 1000,
        bool $includeSessions = true,
    ): array {
        $limit = max(1, min(2000, $limit));
        $skipped = $this->getSkippedTables($includeSessions);
        $metaMap = collect($this->inspectTables($skipped, $includeSessions))->keyBy('name');
        $meta = $metaMap->get($table);

        if (! $meta) {
            throw new RuntimeException("Table [{$table}] is not eligible for migration export.");
        }

        $query = DB::table($table);

        if ($table === 'sessions') {
            $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
            $query->where('last_activity', '>=', $cutoff);
        }

        $singlePk = $meta['single_pk'] ?? null;
        $pkIsInt = (bool) ($meta['single_pk_is_int'] ?? false);
        $orderCols = $meta['order_columns'] ?? [];

        if ($singlePk !== null) {
            if ($afterPk !== null && $afterPk !== '') {
                $cursorVal = $pkIsInt ? (int) $afterPk : $afterPk;
                $query->where($singlePk, '>', $cursorVal);
            }
            $query->orderBy($singlePk, 'asc');
        } else {
            foreach ($orderCols as $col) {
                $query->orderBy($col, 'asc');
            }
            if ($offset > 0) {
                $query->offset($offset);
            }
        }

        $rows = $query->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        if ($hasMore) {
            $rows = $rows->take($limit);
        }

        $binaryCols = collect($meta['columns'])
            ->filter(fn (array $c): bool => (bool) $c['is_binary'])
            ->pluck('name')
            ->all();
        $binaryFlip = array_flip($binaryCols);

        $serializedRows = [];
        $nextCursor = null;

        foreach ($rows as $row) {
            $arr = (array) $row;

            if ($singlePk !== null && array_key_exists($singlePk, $arr)) {
                $nextCursor = (string) $arr[$singlePk];
            }

            foreach ($arr as $colName => $val) {
                if ($val !== null && isset($binaryFlip[$colName])) {
                    $arr[$colName] = ['__b64' => base64_encode((string) $val)];
                }
            }

            $serializedRows[] = $arr;
        }

        $json = json_encode($serializedRows, JSON_THROW_ON_ERROR);
        $gz = gzencode($json, 6);
        if ($gz === false) {
            throw new RuntimeException("Failed to compress chunk for table [{$table}].");
        }

        $count = count($serializedRows);

        return [
            'table' => $table,
            'count' => $count,
            'has_more' => $hasMore,
            'next_cursor' => $singlePk !== null ? $nextCursor : null,
            'next_offset' => $singlePk === null ? ($offset + $count) : 0,
            'sha256' => hash('sha256', $gz),
            'payload_gz_b64' => base64_encode($gz),
        ];
    }

    /**
     * Stream a validated chunk of a storage file safely.
     *
     * @return array<string, mixed>
     */
    public function readFileChunk(string $scope, string $relativePath, int $offset = 0, int $length = 1572864): array
    {
        $root = $this->resolveScopeRoot($scope);
        $normalized = $this->sanitizeRelativePath($relativePath);

        if ($this->shouldSkipRelativePath($scope, $normalized)) {
            throw new RuntimeException('Requested file is excluded from migration.');
        }

        $fullPath = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $realRoot = realpath($root);
        $realFile = realpath($fullPath);

        if (! $realRoot || ! $realFile || ! is_file($realFile) || ! str_starts_with($realFile, $realRoot.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException("File not found: [{$scope}:{$normalized}].");
        }

        $totalSize = filesize($realFile);
        if ($totalSize === false) {
            throw new RuntimeException("Cannot determine size of [{$scope}:{$normalized}].");
        }

        $offset = max(0, $offset);
        $length = max(1, min(4194304, $length));

        $fh = @fopen($realFile, 'rb');
        if (! $fh) {
            throw new RuntimeException("Cannot open file [{$scope}:{$normalized}].");
        }

        try {
            if ($offset > 0) {
                fseek($fh, $offset);
            }
            $bytes = $totalSize === 0 ? '' : (fread($fh, $length) ?: '');
        } finally {
            fclose($fh);
        }

        $bytesRead = strlen($bytes);
        $eof = ($offset + $bytesRead) >= $totalSize;
        $gz = gzencode($bytes, 5);
        if ($gz === false) {
            throw new RuntimeException('Failed to compress file chunk.');
        }

        return [
            'scope' => $scope,
            'path' => $normalized,
            'offset' => $offset,
            'bytes_read' => $bytesRead,
            'total_size' => $totalSize,
            'eof' => $eof,
            'chunk_sha256' => hash('sha256', $bytes),
            'full_sha256' => hash_file('sha256', $realFile),
            'content_gz_b64' => base64_encode($gz),
        ];
    }

    /**
     * @param  list<string>  $skipTables
     * @return list<array<string, mixed>>
     */
    public function inspectTables(array $skipTables = self::ALWAYS_SKIP_TABLES, bool $includeSessions = true): array
    {
        $connName = (string) config('database.default');
        $dbName = (string) config("database.connections.{$connName}.database");
        $skipLookup = array_flip($skipTables);

        $tableInfos = DB::select(
            "SELECT TABLE_NAME AS name, COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) AS data_bytes, AUTO_INCREMENT AS auto_increment
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME ASC",
            [$dbName]
        );

        $result = [];
        foreach ($tableInfos as $info) {
            $name = (string) $info->name;
            if (isset($skipLookup[$name])) {
                continue;
            }

            $columnsRaw = DB::select("SHOW COLUMNS FROM `{$name}`");
            $columns = [];
            $colNames = [];
            foreach ($columnsRaw as $col) {
                $colType = (string) $col->Type;
                $isBinary = stripos($colType, 'blob') !== false
                    || stripos($colType, 'binary') !== false
                    || stripos($colType, 'varbinary') !== false;

                $columns[] = [
                    'name' => (string) $col->Field,
                    'type' => $colType,
                    'nullable' => $col->Null === 'YES',
                    'is_binary' => $isBinary,
                ];
                $colNames[] = (string) $col->Field;
            }

            $pkKeys = DB::select("SHOW KEYS FROM `{$name}` WHERE Key_name = 'PRIMARY'");
            usort($pkKeys, fn ($a, $b): int => (int) $a->Seq_in_index <=> (int) $b->Seq_in_index);
            $pkCols = array_map(fn ($k): string => (string) $k->Column_name, $pkKeys);

            $singlePk = count($pkCols) === 1 ? $pkCols[0] : null;
            $singlePkIsInt = false;
            if ($singlePk !== null) {
                foreach ($columns as $c) {
                    if ($c['name'] === $singlePk) {
                        $singlePkIsInt = (bool) preg_match('/\b(tiny|small|medium|big)?int\b/i', $c['type']);
                        break;
                    }
                }
            }

            $countQuery = DB::table($name);
            if ($name === 'sessions' && $includeSessions) {
                $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
                $countQuery->where('last_activity', '>=', $cutoff);
            }

            $result[] = [
                'name' => $name,
                'row_count' => (int) $countQuery->count(),
                'data_bytes' => (int) $info->data_bytes,
                'auto_increment' => $info->auto_increment !== null ? (int) $info->auto_increment : null,
                'single_pk' => $singlePk,
                'single_pk_is_int' => $singlePkIsInt,
                'order_columns' => ! empty($pkCols) ? $pkCols : $colNames,
                'columns' => $columns,
            ];
        }

        return $result;
    }

    /**
     * @return list<array{scope: string, path: string, size: int, sha256: string}>
     */
    public function inspectFiles(): array
    {
        $files = [];
        foreach (['public', 'private', 'google'] as $scope) {
            $root = $this->resolveScopeRoot($scope);
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            $rootPrefix = rtrim(str_replace('\\', '/', $root), '/').'/';
            foreach ($iterator as $fileInfo) {
                if (! $fileInfo->isFile()) {
                    continue;
                }

                $full = str_replace('\\', '/', $fileInfo->getPathname());
                if (! str_starts_with($full, $rootPrefix)) {
                    continue;
                }

                $rel = substr($full, strlen($rootPrefix));
                if ($this->shouldSkipRelativePath($scope, $rel)) {
                    continue;
                }

                $files[] = [
                    'scope' => $scope,
                    'path' => $rel,
                    'size' => (int) $fileInfo->getSize(),
                    'sha256' => (string) hash_file('sha256', $fileInfo->getPathname()),
                ];
            }
        }

        usort($files, fn (array $a, array $b): int => [$a['scope'], $a['path']] <=> [$b['scope'], $b['path']]);

        return $files;
    }

    public function resolveScopeRoot(string $scope): string
    {
        return match ($scope) {
            'public' => storage_path('app/public'),
            'private' => storage_path('app/private'),
            'google' => storage_path('app/google'),
            default => throw new RuntimeException("Invalid file scope [{$scope}]."),
        };
    }

    public function sanitizeRelativePath(string $relativePath): string
    {
        $clean = str_replace('\\', '/', trim($relativePath, "/\\ \t\n\r"));
        if ($clean === '' || str_contains($clean, "\0") || str_contains($clean, '..')) {
            throw new RuntimeException('Invalid relative file path.');
        }

        return $clean;
    }

    public function shouldSkipRelativePath(string $scope, string $relativePath): bool
    {
        $base = basename($relativePath);
        if (in_array($base, ['.gitignore', '.htaccess', '.DS_Store', 'Thumbs.db'], true)) {
            return true;
        }

        if ($scope === 'private') {
            if ($relativePath === 'livewire-tmp' || str_starts_with($relativePath, 'livewire-tmp/')) {
                return true;
            }
            if ($relativePath === 'server-migrations' || str_starts_with($relativePath, 'server-migrations/')) {
                return true;
            }
        }

        return false;
    }
}
