<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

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
        $disk = $this->receiptsDisk();

        $dateDir = now('UTC')->format('Y/m');
        $cleanPrefix = trim($prefix, '/');
        $directory = $cleanPrefix !== '' ? "{$cleanPrefix}/{$dateDir}" : $dateDir;
        $filename = Str::uuid()->toString().'.'.$canonicalExt;
        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $filename, [
            'ContentType' => $detectedMime,
            'CacheControl' => 'private, no-store, max-age=0',
        ]);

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
     * Validate and store an owner-uploaded public image (QR code or portrait) on the configured public media disk.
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
        $disk = $this->publicMediaDisk();
        $storedPath = Storage::disk($disk)->putFileAs(trim($subdirectory, '/'), $file, $filename, [
            'ContentType' => $detectedMime,
            'CacheControl' => 'public, max-age=31536000, immutable',
        ]);

        if ($storedPath === false) {
            throw new \RuntimeException('Failed to store public image.');
        }

        return $storedPath;
    }

    public function receiptsDisk(): string
    {
        $disk = (string) config('filesystems.receipts_disk', 'receipts');

        return array_key_exists($disk, (array) config('filesystems.disks', []))
            ? $disk
            : 'receipts';
    }

    public function publicMediaDisk(): string
    {
        $disk = (string) config('filesystems.public_media_disk', 'public');

        return array_key_exists($disk, (array) config('filesystems.disks', []))
            ? $disk
            : 'public';
    }

    public function publicMediaUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($this->publicMediaDisk());

        return $storage->url($path);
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

    public function hashStoredFile(string $disk, ?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        try {
            $storage = Storage::disk($disk);
            if (! $storage->exists($path)) {
                return null;
            }

            $contents = $storage->get($path);

            return is_string($contents) && $contents !== '' ? hash('sha256', $contents) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function streamPrivateReceipt(
        string $disk,
        string $path,
        string $mimeType,
        string $downloadFilename,
        bool $forceDownload = false,
        bool $isPublic = false,
    ): Response {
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

        $frameAncestors = ["'self'"];
        $appOrigin = $this->extractOrigin((string) config('app.url', ''));
        $frontendOrigin = $this->extractOrigin((string) config('app.frontend_url', ''));
        $hasCrossOriginFrontend = $frontendOrigin !== null && $frontendOrigin !== $appOrigin;

        if ($hasCrossOriginFrontend) {
            $frameAncestors[] = $frontendOrigin;
        }

        // Scalable cloud path (Cloudflare R2 / S3): redirect to a short-lived signed URL so
        // file bytes stream directly from object storage edge instead of holding PHP-FPM workers.
        if ($this->shouldUseSignedUrl($disk, $storage)) {
            $ttlSeconds = max(30, min(900, (int) config('filesystems.receipts_signed_url_ttl', 300)));
            $signedUrl = $storage->temporaryUrl($path, now()->addSeconds($ttlSeconds), [
                'ResponseContentType' => $mimeType,
                'ResponseContentDisposition' => "{$disposition}; filename=\"{$safeName}\"",
                'ResponseCacheControl' => $cacheControl,
            ]);

            $redirectHeaders = [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'Content-Security-Policy' => "default-src 'none'; script-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors ".implode(' ', $frameAncestors),
            ];

            if (! $hasCrossOriginFrontend) {
                $redirectHeaders['X-Frame-Options'] = 'SAMEORIGIN';
            }

            return redirect()->away($signedUrl, 302, $redirectHeaders);
        }

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; script-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors ".implode(' ', $frameAncestors),
            'Cache-Control' => $cacheControl,
        ];

        // Keep legacy X-Frame-Options aligned on same-origin setups; omit it when a
        // cross-origin FRONTEND_URL is explicitly allowlisted via CSP frame-ancestors.
        if (! $hasCrossOriginFrontend) {
            $headers['X-Frame-Options'] = 'SAMEORIGIN';
        }

        return $storage->response($path, $safeName, $headers);
    }

    private function shouldUseSignedUrl(string $disk, FilesystemAdapter $storage): bool
    {
        if (! (bool) config('filesystems.receipts_use_signed_urls', true)) {
            return false;
        }

        if (in_array($disk, ['local', 'public', 'receipts'], true)) {
            return false;
        }

        return config("filesystems.disks.{$disk}.driver") === 's3'
            || $storage->providesTemporaryUrls();
    }

    private function extractOrigin(string $url): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';

        return "{$scheme}://{$host}{$port}";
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

        $this->assertNoExecutableMarkup($contents, $field);

        if ($detectedMime === 'application/pdf') {
            if (! str_starts_with($contents, '%PDF-')) {
                throw ValidationException::withMessages([
                    $field => ['Uploaded PDF failed signature validation.'],
                ]);
            }

            if ($this->containsActivePdfContent($contents)) {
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

    /**
     * Block embedded PHP/HTML/script polyglots without triggering false positives on
     * random compressed binary sequences (for example raw 3-byte 0x3C 0x3F 0x3D bytes inside JPEG data).
     */
    private function assertNoExecutableMarkup(string $contents, string $field): void
    {
        $patterns = [
            '/<\?php[\x09\x0A\x0D\x20][\x09\x0A\x0D\x20-\x7E]/i',
            '/<\?=[\x09\x0A\x0D\x20-\x7E]{1,512}\?>/',
            '/<\?=[\x09\x0A\x0D\x20-\x7E]{1,512}\z/',
            '/<script(?:\s[^<>]{0,200})?>/i',
            '/<!doctype\s+html\b/i',
            '/<html(?:\s[^<>]{0,200})?>/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                throw ValidationException::withMessages([
                    $field => ['Executable or script content is not allowed.'],
                ]);
            }
        }
    }

    /**
     * Detect active PDF actions/scripts using case-sensitive PDF name syntax so
     * compressed FlateDecode binary streams do not false-positive on short tokens like "/js".
     */
    private function containsActivePdfContent(string $contents): bool
    {
        if (preg_match('/\/(?:JavaScript|OpenAction|Launch|EmbeddedFile)(?=[\s\/<\(\[\x00]|$)/', $contents) === 1) {
            return true;
        }

        return preg_match('/\/JS(?:[ \t\r\n]{0,32}[\(<]|[ \t\r\n]{1,32}\d{1,10}[ \t\r\n]{1,16}\d{1,10}[ \t\r\n]{1,16}R\b)/', $contents) === 1;
    }
}
