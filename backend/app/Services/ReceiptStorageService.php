<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptStorageService
{
    public const MAX_RECEIPT_BYTES = 5_242_880; // 5 MB

    public const MAX_PUBLIC_IMAGE_BYTES = 2_097_152; // 2 MB

    public const MAX_IMAGE_DIMENSION = 8_000;

    public const MAX_IMAGE_PIXELS = 36_000_000; // Decompression-bomb ceiling

    /** @var array<string, string> */
    private const ALLOWED_RECEIPT_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    /** @var array<string, string> */
    private const ALLOWED_PUBLIC_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @var array<string, int> */
    private const EXPECTED_IMAGE_TYPES = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
    ];

    /**
     * Validate receipt size, MIME, and content signature, then return its SHA-256 fingerprint
     * BEFORE touching private disk storage.
     */
    public function computeFileSha256(UploadedFile $file, string $field = 'receipt'): string
    {
        $realPath = $file->getRealPath();
        if (! $file->isValid() || $realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                $field => ['The uploaded receipt file could not be processed.'],
            ]);
        }

        $size = (int) @filesize($realPath);
        if ($size <= 0 || $size > self::MAX_RECEIPT_BYTES) {
            throw ValidationException::withMessages([
                $field => ['Receipt file must be non-empty and no larger than 5 MB.'],
            ]);
        }

        $detectedMime = $this->detectMime($realPath);
        if (! array_key_exists($detectedMime, self::ALLOWED_RECEIPT_MIMES)) {
            throw ValidationException::withMessages([
                $field => ['Receipt must be a valid JPG, PNG, WebP image, or PDF document.'],
            ]);
        }

        $contents = $this->verifyContentSignature($realPath, $detectedMime, $field);

        return hash('sha256', $contents);
    }

    /**
     * Validate actual file content (size, MIME via finfo, image structure or PDF header)
     * and store under a random UUID filename on the private receipts disk.
     *
     * @return array{disk: string, path: string, mime_type: string, size_bytes: int, original_ext: string, sha256: string}
     */
    public function storePrivateReceipt(UploadedFile $file, string $field = 'receipt', string $prefix = ''): array
    {
        $realPath = $file->getRealPath();
        if (! $file->isValid() || $realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                $field => ['The uploaded receipt file could not be processed.'],
            ]);
        }

        $size = (int) @filesize($realPath);
        if ($size <= 0 || $size > self::MAX_RECEIPT_BYTES) {
            throw ValidationException::withMessages([
                $field => ['Receipt file must be non-empty and no larger than 5 MB.'],
            ]);
        }

        $detectedMime = $this->detectMime($realPath);
        if (! array_key_exists($detectedMime, self::ALLOWED_RECEIPT_MIMES)) {
            throw ValidationException::withMessages([
                $field => ['Receipt must be a valid JPG, PNG, WebP image, or PDF document.'],
            ]);
        }

        $contents = $this->verifyContentSignature($realPath, $detectedMime, $field);
        $sha256 = hash('sha256', $contents);

        $canonicalExt = self::ALLOWED_RECEIPT_MIMES[$detectedMime];
        $disk = (string) config('filesystems.receipts_disk', env('RECEIPTS_DISK', 'receipts'));
        if (! array_key_exists($disk, (array) config('filesystems.disks', []))) {
            $disk = 'receipts';
        }

        $dateDir = now('UTC')->format('Y/m');
        $cleanPrefix = trim($prefix, '/');
        $directory = $cleanPrefix !== '' ? "{$cleanPrefix}/{$dateDir}" : $dateDir;
        $filename = Str::uuid()->toString().'.'.$canonicalExt;
        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw new \RuntimeException('Failed to store payment receipt on private disk.');
        }

        return [
            'disk' => $disk,
            'path' => $storedPath,
            'mime_type' => $detectedMime,
            'size_bytes' => $size,
            'original_ext' => $canonicalExt,
            'sha256' => $sha256,
        ];
    }

    /**
     * Validate and store an owner-uploaded public image (QR code or portrait) on the public disk.
     */
    public function storePublicImage(UploadedFile $file, string $subdirectory, string $field = 'image'): string
    {
        $realPath = $file->getRealPath();
        if (! $file->isValid() || $realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                $field => ['The uploaded image could not be processed.'],
            ]);
        }

        $size = (int) filesize($realPath);
        if ($size <= 0 || $size > self::MAX_PUBLIC_IMAGE_BYTES) {
            throw ValidationException::withMessages([
                $field => ['Image must be non-empty and no larger than 2 MB.'],
            ]);
        }

        $detectedMime = $this->detectMime($realPath);
        if (! array_key_exists($detectedMime, self::ALLOWED_PUBLIC_IMAGE_MIMES)) {
            throw ValidationException::withMessages([
                $field => ['Image must be a valid JPG, PNG, or WebP file.'],
            ]);
        }

        $this->verifyContentSignature($realPath, $detectedMime, $field);

        $canonicalExt = self::ALLOWED_PUBLIC_IMAGE_MIMES[$detectedMime];
        $filename = Str::uuid()->toString().'.'.$canonicalExt;
        $storedPath = Storage::disk('public')->putFileAs(trim($subdirectory, '/'), $file, $filename);

        if ($storedPath === false) {
            throw new \RuntimeException('Failed to store public image.');
        }

        return $storedPath;
    }

    public function deleteQuietly(string $disk, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (\Throwable) {
            // Best-effort cleanup only.
        }
    }

    public function streamPrivateReceipt(
        string $disk,
        string $path,
        string $mimeType,
        string $downloadFilename,
        bool $forceDownload = false,
        bool $isPublic = false,
    ): StreamedResponse {
        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($disk);

        if (! $storage->exists($path)) {
            abort(404, 'Receipt file not found.');
        }

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadFilename) ?: 'receipt';
        $disposition = $forceDownload ? 'attachment' : 'inline';
        $cacheControl = $isPublic
            ? 'public, max-age=300'
            : 'private, no-store, max-age=0';

        return $storage->response($path, $safeName, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; script-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors 'self'",
            'Cache-Control' => $cacheControl,
        ]);
    }

    private function detectMime(string $realPath): string
    {
        $sample = @file_get_contents($realPath, false, null, 0, 65536);
        if ($sample === false || $sample === '') {
            return 'application/octet-stream';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($sample);

        return is_string($detected) ? strtolower(trim($detected)) : 'application/octet-stream';
    }

    private function verifyContentSignature(string $realPath, string $detectedMime, string $field): string
    {
        $contents = @file_get_contents($realPath, false, null, 0, self::MAX_RECEIPT_BYTES + 1);
        if ($contents === false || $contents === '') {
            throw ValidationException::withMessages([
                $field => ['Unable to inspect uploaded file contents.'],
            ]);
        }

        $lowerContents = strtolower($contents);
        foreach (['<?php', '<?=', '<script', '<!doctype html', '<html'] as $disallowedToken) {
            if (str_contains($lowerContents, $disallowedToken)) {
                throw ValidationException::withMessages([
                    $field => ['Executable or script content is not allowed.'],
                ]);
            }
        }

        if ($detectedMime === 'application/pdf') {
            if (! str_starts_with($contents, '%PDF-')) {
                throw ValidationException::withMessages([
                    $field => ['Uploaded PDF failed signature validation.'],
                ]);
            }

            if (preg_match('/\/(JavaScript|JS|OpenAction|Launch|EmbeddedFile)\b/i', $contents) === 1) {
                throw ValidationException::withMessages([
                    $field => ['PDF files containing embedded scripts or actions are not allowed.'],
                ]);
            }

            return $contents;
        }

        $info = @getimagesize($realPath);
        $expectedType = self::EXPECTED_IMAGE_TYPES[$detectedMime] ?? null;
        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if (
            $info === false
            || $width <= 0
            || $height <= 0
            || ($info[2] ?? null) !== $expectedType
        ) {
            throw ValidationException::withMessages([
                $field => ['Uploaded image appears corrupted or does not match its declared format.'],
            ]);
        }

        if (
            $width > self::MAX_IMAGE_DIMENSION
            || $height > self::MAX_IMAGE_DIMENSION
            || ($width * $height) > self::MAX_IMAGE_PIXELS
        ) {
            throw ValidationException::withMessages([
                $field => ['Uploaded image dimensions exceed the safe maximum limit.'],
            ]);
        }

        return $contents;
    }
}
