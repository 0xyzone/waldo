<?php

namespace App\Http\Controllers;

use App\Filament\Resources\EmployeeIdPhotos\EmployeeIdPhotoResource;
use App\Services\EmployeeIdPhotoBatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class EmployeeIdPhotoBatchUploadController extends Controller
{
    public function store(Request $request, EmployeeIdPhotoBatchService $batchService): JsonResponse
    {
        abort_unless(
            EmployeeIdPhotoResource::canBatchUpload(),
            403,
            'You do not have permission to upload employee ID photos.'
        );

        $validated = $request->validate([
            'overwrite' => ['nullable', 'boolean'],
            'zip' => ['nullable', 'file', 'mimes:zip', 'max:65536'],
            'files' => ['nullable', 'array', 'max:15'],
            'files.*' => ['required', 'file', 'max:16384'],
            'codes' => ['nullable', 'array'],
            'codes.*' => ['nullable', 'string', 'max:64'],
            'filenames' => ['nullable', 'array'],
            'filenames.*' => ['nullable', 'string', 'max:255'],
        ]);

        $overwrite = (bool) ($validated['overwrite'] ?? false);

        if ($request->hasFile('zip')) {
            $zipFile = $request->file('zip');
            $realPath = $zipFile instanceof UploadedFile ? $zipFile->getRealPath() : false;

            if (! is_string($realPath) || $realPath === '') {
                return response()->json([
                    'message' => 'Uploaded ZIP archive could not be read.',
                    'results' => [],
                ], 422);
            }

            $results = $batchService->processZipArchive($realPath, $overwrite);

            return response()->json([
                'results' => $results,
            ]);
        }

        $uploadedFiles = $request->file('files', []);
        if (! is_array($uploadedFiles) || $uploadedFiles === []) {
            return response()->json([
                'message' => 'No image files were received in this upload chunk.',
                'results' => [],
            ], 422);
        }

        $codes = $validated['codes'] ?? [];
        $filenames = $validated['filenames'] ?? [];
        $knownCodesMap = $batchService->buildKnownCodesMap();
        $results = [];

        foreach ($uploadedFiles as $index => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $results[] = [
                    'status' => 'error',
                    'employee_code' => strtoupper(trim((string) ($codes[$index] ?? ''))),
                    'filename' => (string) ($filenames[$index] ?? 'unknown'),
                    'message' => 'Uploaded file failed transfer validation.',
                ];

                continue;
            }

            $originalName = (string) ($filenames[$index] ?? $file->getClientOriginalName());
            $explicitCode = strtoupper(trim((string) ($codes[$index] ?? '')));
            $matchedCode = $explicitCode !== ''
                ? ($knownCodesMap[preg_replace('/[^A-Z0-9]/', '', $explicitCode) ?? $explicitCode] ?? $explicitCode)
                : EmployeeIdPhotoBatchService::extractEmployeeCodeFromFilename($originalName, $knownCodesMap);

            if ($matchedCode === null || $matchedCode === '') {
                $results[] = [
                    'status' => 'unmatched',
                    'employee_code' => '',
                    'filename' => $originalName,
                    'message' => 'Could not match filename to an employee code.',
                ];

                continue;
            }

            $bytes = @file_get_contents($file->getRealPath());
            if (! is_string($bytes) || $bytes === '') {
                $results[] = [
                    'status' => 'error',
                    'employee_code' => $matchedCode,
                    'filename' => $originalName,
                    'message' => 'Uploaded file is empty or unreadable.',
                ];

                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'png');

            $results[] = $batchService->applyPhotoBytesForEmployee(
                employeeCode: $matchedCode,
                bytes: $bytes,
                extension: $ext,
                overwrite: $overwrite,
                sourceFilename: $originalName,
            );
        }

        return response()->json([
            'results' => $results,
        ]);
    }
}
