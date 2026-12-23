<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeIdPhoto;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class EmployeeIdPhotoBatchService
{
    /**
     * Allowed image extensions for batch photo matching.
     *
     * @var list<string>
     */
    public const ALLOWED_IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * Maximum single image byte size accepted by batch processor (16 MB).
     */
    public const MAX_IMAGE_BYTES = 16 * 1024 * 1024;

    /**
     * Build the full employee directory lookup array used by the Batch Upload UI
     * and server-side matching.
     *
     * @return list<array{
     *     code: string,
     *     name: string,
     *     department: string,
     *     designation: string,
     *     status: string,
     *     has_photo: bool,
     *     photo_url: ?string
     * }>
     */
    public function buildDirectoryLookup(): array
    {
        $employees = Employee::query()
            ->with(['department:id,name', 'designation:id,name', 'idPhoto'])
            ->get([
                'employee_code',
                'first_name',
                'middle_name',
                'last_name',
                'department_id',
                'designation_id',
                'employee_status',
            ])
            ->sort(function (Employee $a, Employee $b): int {
                $numA = (int) preg_replace('/\D+/', '', (string) $a->employee_code);
                $numB = (int) preg_replace('/\D+/', '', (string) $b->employee_code);

                if ($numA !== $numB) {
                    return $numA <=> $numB;
                }

                return strnatcasecmp((string) $a->employee_code, (string) $b->employee_code);
            })
            ->values();

        $rows = [];
        foreach ($employees as $employee) {
            $idPhoto = $employee->idPhoto;
            $hasPhoto = $idPhoto instanceof EmployeeIdPhoto && $idPhoto->hasPhoto();

            $rows[] = [
                'code' => strtoupper(trim((string) $employee->employee_code)),
                'name' => trim((string) $employee->name),
                'department' => trim((string) ($employee->department?->name ?? 'Unassigned')),
                'designation' => trim((string) ($employee->designation?->name ?? 'Unassigned')),
                'status' => trim((string) ($employee->employee_status ?? 'Active')),
                'has_photo' => $hasPhoto,
                'photo_url' => $hasPhoto ? $idPhoto->photo_url : null,
            ];
        }

        return $rows;
    }

    /**
     * Build a normalized lookup map: [NORMALIZED_ALNUM_CODE => CANONICAL_CODE].
     *
     * @return array<string, string>
     */
    public function buildKnownCodesMap(): array
    {
        $map = [];
        foreach (Employee::query()->pluck('employee_code') as $code) {
            $canonical = strtoupper(trim((string) $code));
            if ($canonical === '') {
                continue;
            }

            $normalized = self::normalizeCodeToken($canonical);
            if ($normalized !== '') {
                $map[$normalized] = $canonical;
            }
            $map[$canonical] = $canonical;
        }

        return $map;
    }

    /**
     * Extract a matching canonical employee code from an uploaded filename.
     * Supports formats like: "CWD001.png", "cwd001.jpg", "CWD-001.png",
     * "CWD001 - Prabal Pradhan.png", "CWD001_portrait.webp", or "CWD001 (1).png".
     *
     * @param  array<string, string>  $knownCodesMap
     */
    public static function extractEmployeeCodeFromFilename(string $filename, array $knownCodesMap): ?string
    {
        $basename = basename(str_replace('\\', '/', trim($filename)));
        $stem = trim((string) pathinfo($basename, PATHINFO_FILENAME));

        if ($stem === '') {
            return null;
        }

        $upperStem = strtoupper($stem);

        // 1. Exact stem match or normalized stem match (e.g. CWD001, CWD-001, CWD 001)
        if (isset($knownCodesMap[$upperStem])) {
            return $knownCodesMap[$upperStem];
        }

        $normalizedStem = self::normalizeCodeToken($upperStem);
        if ($normalizedStem !== '' && isset($knownCodesMap[$normalizedStem])) {
            return $knownCodesMap[$normalizedStem];
        }

        // 2. Leading delimiter-separated token (e.g. "CWD001 - Prabal Pradhan", "CWD001_crop", "CWD001 (1)")
        $tokens = preg_split('/[\s_\-\(\)\[\]\.,]+/', $upperStem, -1, PREG_SPLIT_NO_EMPTY);
        if (is_array($tokens) && $tokens !== []) {
            $first = self::normalizeCodeToken($tokens[0]);
            if ($first !== '' && isset($knownCodesMap[$first])) {
                return $knownCodesMap[$first];
            }

            if (count($tokens) >= 2) {
                $joinedTwo = self::normalizeCodeToken($tokens[0].$tokens[1]);
                if ($joinedTwo !== '' && isset($knownCodesMap[$joinedTwo])) {
                    return $knownCodesMap[$joinedTwo];
                }
            }
        }

        // 3. Leading prefixed code pattern (e.g. "CWD001Prabal" or "CWD-001Prabal")
        if (preg_match('/^([A-Z]{2,10}[-_ ]?\d{1,6})(?:[^A-Z0-9]|$)/', $upperStem, $matches) === 1) {
            $candidate = self::normalizeCodeToken($matches[1]);
            if ($candidate !== '' && isset($knownCodesMap[$candidate])) {
                return $knownCodesMap[$candidate];
            }
        }

        return null;
    }

    /**
     * Validate raster image bytes, normalize to a canonical transparent circular PNG
     * named after the lowercase employee code, and persist on EmployeeIdPhoto.
     *
     * @return array{
     *     status: 'uploaded'|'overwritten'|'skipped'|'unmatched'|'error',
     *     employee_code: string,
     *     employee_name?: string,
     *     filename: string,
     *     photo_url?: ?string,
     *     message: string
     * }
     */
    public function applyPhotoBytesForEmployee(
        string $employeeCode,
        string $bytes,
        string $extension = 'png',
        bool $overwrite = false,
        string $sourceFilename = '',
    ): array {
        $normalizedCode = strtoupper(trim($employeeCode));
        $displayFile = $sourceFilename !== '' ? $sourceFilename : ($normalizedCode.'.'.$extension);

        if ($normalizedCode === '') {
            return [
                'status' => 'unmatched',
                'employee_code' => '',
                'filename' => $displayFile,
                'message' => 'Could not determine employee code from filename.',
            ];
        }

        $employee = Employee::query()
            ->where('employee_code', $normalizedCode)
            ->first();

        if (! $employee instanceof Employee) {
            return [
                'status' => 'unmatched',
                'employee_code' => $normalizedCode,
                'filename' => $displayFile,
                'message' => "No employee found matching code {$normalizedCode}.",
            ];
        }

        $record = EmployeeIdPhoto::firstOrCreate([
            'employee_code' => $employee->employee_code,
        ]);

        $hadPhoto = $record->hasPhoto();
        if ($hadPhoto && ! $overwrite) {
            return [
                'status' => 'skipped',
                'employee_code' => $employee->employee_code,
                'employee_name' => $employee->name,
                'filename' => $displayFile,
                'photo_url' => $record->photo_url,
                'message' => 'Skipped because employee already has an ID photo.',
            ];
        }

        if ($bytes === '' || strlen($bytes) > self::MAX_IMAGE_BYTES) {
            return [
                'status' => 'error',
                'employee_code' => $employee->employee_code,
                'employee_name' => $employee->name,
                'filename' => $displayFile,
                'message' => 'Image file is empty or exceeds the 16 MB per-image limit.',
            ];
        }

        $imageInfo = @getimagesizefromstring($bytes);
        $allowedMimeTypes = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];
        if (! is_array($imageInfo) || ! in_array($imageInfo[2] ?? 0, $allowedMimeTypes, true)) {
            return [
                'status' => 'error',
                'employee_code' => $employee->employee_code,
                'employee_name' => $employee->name,
                'filename' => $displayFile,
                'message' => 'File is not a valid PNG, JPG, JPEG, or WebP image.',
            ];
        }

        $disk = Storage::disk(EmployeeIdPhoto::PHOTO_DISK);
        $cleanExt = strtolower(trim($extension));
        if (! in_array($cleanExt, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
            $cleanExt = match ($imageInfo[2]) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_WEBP => 'webp',
                default => 'png',
            };
        }

        $tmpPath = EmployeeIdPhoto::PHOTO_DIRECTORY.'/_batch_tmp_'.Str::uuid().'.'.$cleanExt;

        try {
            $written = $disk->put($tmpPath, $bytes);
            if (! $written || ! $disk->exists($tmpPath)) {
                return [
                    'status' => 'error',
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->name,
                    'filename' => $displayFile,
                    'message' => 'Could not write temporary image to storage.',
                ];
            }

            $record->photo_path = $tmpPath;
            $record->save();
            $record->refresh();

            $savedPath = ltrim((string) $record->photo_path, '/');
            $expectedPath = EmployeeIdPhoto::canonicalStoragePath($employee->employee_code);
            if ($savedPath !== $expectedPath || ! $disk->exists($savedPath)) {
                return [
                    'status' => 'error',
                    'employee_code' => $employee->employee_code,
                    'employee_name' => $employee->name,
                    'filename' => $displayFile,
                    'message' => 'Image normalization to circular PNG did not complete.',
                ];
            }

            return [
                'status' => $hadPhoto ? 'overwritten' : 'uploaded',
                'employee_code' => $employee->employee_code,
                'employee_name' => $employee->name,
                'filename' => $displayFile,
                'photo_url' => $record->photo_url,
                'message' => $hadPhoto ? 'Replaced existing ID photo.' : 'Saved and linked circular ID photo.',
            ];
        } finally {
            if ($disk->exists($tmpPath)) {
                $disk->delete($tmpPath);
            }
        }
    }

    /**
     * Extract and process all valid employee images from a ZIP archive file path.
     * Useful as a server-side ZIP endpoint fallback or CLI/batch import.
     *
     * @return list<array<string, mixed>>
     */
    public function processZipArchive(string $zipPath, bool $overwrite = false): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [[
                'status' => 'error',
                'employee_code' => '',
                'filename' => basename($zipPath),
                'message' => 'Server ZipArchive extension is not available.',
            ]];
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return [[
                'status' => 'error',
                'employee_code' => '',
                'filename' => basename($zipPath),
                'message' => 'Could not open ZIP archive.',
            ]];
        }

        $knownCodesMap = $this->buildKnownCodesMap();
        $results = [];
        $seenCodes = [];

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string) $zip->getNameIndex($i);
                if ($entryName === '' || str_ends_with($entryName, '/')) {
                    continue;
                }

                // Skip macOS metadata folders / hidden files
                if (str_contains($entryName, '__MACOSX/') || str_starts_with(basename($entryName), '.')) {
                    continue;
                }

                $ext = strtolower((string) pathinfo($entryName, PATHINFO_EXTENSION));
                if (! in_array($ext, self::ALLOWED_IMAGE_EXTENSIONS, true)) {
                    continue;
                }

                $matchedCode = self::extractEmployeeCodeFromFilename($entryName, $knownCodesMap);
                if ($matchedCode === null) {
                    $results[] = [
                        'status' => 'unmatched',
                        'employee_code' => '',
                        'filename' => basename($entryName),
                        'message' => 'Filename does not match any employee code.',
                    ];

                    continue;
                }

                if (isset($seenCodes[$matchedCode])) {
                    $results[] = [
                        'status' => 'skipped',
                        'employee_code' => $matchedCode,
                        'filename' => basename($entryName),
                        'message' => "Duplicate file in ZIP for {$matchedCode} (kept first occurrence).",
                    ];

                    continue;
                }

                $seenCodes[$matchedCode] = true;
                $bytes = $zip->getFromIndex($i);

                if (! is_string($bytes) || $bytes === '') {
                    $results[] = [
                        'status' => 'error',
                        'employee_code' => $matchedCode,
                        'filename' => basename($entryName),
                        'message' => 'ZIP entry is empty or unreadable.',
                    ];

                    continue;
                }

                $results[] = $this->applyPhotoBytesForEmployee(
                    employeeCode: $matchedCode,
                    bytes: $bytes,
                    extension: $ext,
                    overwrite: $overwrite,
                    sourceFilename: basename($entryName),
                );
            }
        } finally {
            $zip->close();
        }

        return $results;
    }

    protected static function normalizeCodeToken(string $token): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($token)));
    }
}
