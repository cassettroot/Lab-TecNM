<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class FileUploadService
{
    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;   // 10 MB
    public const MAX_PDF_BYTES = 20 * 1024 * 1024;     // 20 MB
    public const MAX_DB_BYTES = 50 * 1024 * 1024;      // 50 MB

    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public static function sanitizePrefix(string $prefix, string $fallback = 'file'): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $prefix);
        $clean = trim((string) $clean, '_');
        return $clean !== '' ? $clean : $fallback;
    }

    public static function detectMimeFromFile(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = @finfo_file($finfo, $path);
                @finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower(trim($mime));
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return strtolower(trim($mime));
            }
        }
        return 'application/octet-stream';
    }

    public static function detectMimeFromBuffer(string $bytes): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = @finfo_buffer($finfo, $bytes);
                @finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower(trim($mime));
                }
            }
        }
        return 'application/octet-stream';
    }

    public static function storePhotoFromUploadedFile(
        UploadedFile $file,
        string $prefix = 'photo',
        int $maxBytes = self::MAX_IMAGE_BYTES
    ): string {
        if (!$file->isValid() || $file->getClientOriginalName() === '') {
            throw new InvalidArgumentException('No se recibió un archivo de imagen válido.');
        }

        $tmpPath = $file->getRealPath();
        $size = is_file($tmpPath) ? (int) filesize($tmpPath) : $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = (int) round($maxBytes / (1024 * 1024));
            throw new InvalidArgumentException("La imagen excede el tamaño máximo permitido ({$maxMb} MB) o está vacía.");
        }

        $mime = self::detectMimeFromFile($tmpPath);
        $ext = self::ALLOWED_IMAGE_MIMES[$mime] ?? null;
        if ($ext === null) {
            throw new InvalidArgumentException('Formato de imagen no permitido. Use JPG, PNG, WEBP o GIF válido.');
        }

        $safePrefix = self::sanitizePrefix($prefix, 'photo');
        $filename = $safePrefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $file->move(QrService::getUploadPhotosDir(), $filename);

        return "/static/uploads/photos/{$filename}";
    }

    public static function storePhotoFromBase64(
        string $dataUrl,
        string $prefix = 'photo',
        int $maxBytes = self::MAX_IMAGE_BYTES
    ): string {
        $encoded = $dataUrl;
        if (str_contains($dataUrl, ',')) {
            [, $encoded] = explode(',', $dataUrl, 2);
        }

        $bytes = base64_decode(trim($encoded), true);
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('Los datos Base64 de la imagen son inválidos.');
        }

        if (strlen($bytes) > $maxBytes) {
            $maxMb = (int) round($maxBytes / (1024 * 1024));
            throw new InvalidArgumentException("La imagen excede el tamaño máximo permitido ({$maxMb} MB).");
        }

        $mime = self::detectMimeFromBuffer($bytes);
        $ext = self::ALLOWED_IMAGE_MIMES[$mime] ?? null;
        if ($ext === null) {
            throw new InvalidArgumentException('El contenido decodificado no corresponde a una imagen JPG, PNG, WEBP o GIF válida.');
        }

        $photosDir = QrService::getUploadPhotosDir();
        if (!is_dir($photosDir)) {
            @mkdir($photosDir, 0775, true);
        }

        $safePrefix = self::sanitizePrefix($prefix, 'photo');
        $filename = $safePrefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        file_put_contents($photosDir . DIRECTORY_SEPARATOR . $filename, $bytes);

        return "/static/uploads/photos/{$filename}";
    }

    public static function storePdfFromUploadedFile(
        UploadedFile $file,
        string $prefix = 'doc',
        int $maxBytes = self::MAX_PDF_BYTES
    ): string {
        if (!$file->isValid() || $file->getClientOriginalName() === '') {
            throw new InvalidArgumentException('No se recibió un archivo PDF válido.');
        }

        $tmpPath = $file->getRealPath();
        $size = is_file($tmpPath) ? (int) filesize($tmpPath) : $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = (int) round($maxBytes / (1024 * 1024));
            throw new InvalidArgumentException("El documento PDF excede el tamaño máximo permitido ({$maxMb} MB) o está vacío.");
        }

        $header = (string) @file_get_contents($tmpPath, false, null, 0, 5);
        $mime = self::detectMimeFromFile($tmpPath);
        if (!str_starts_with($header, '%PDF-') || $mime !== 'application/pdf') {
            throw new InvalidArgumentException('El archivo subido no es un documento PDF auténtico.');
        }

        $safePrefix = self::sanitizePrefix($prefix, 'doc');
        $filename = $safePrefix . '_' . bin2hex(random_bytes(8)) . '.pdf';
        $file->move(QrService::getUploadDocsDir(), $filename);

        return "/static/uploads/documents/{$filename}";
    }

    public static function validateUploadedSqlite(UploadedFile $file, int $maxBytes = self::MAX_DB_BYTES): void
    {
        if (!$file->isValid() || $file->getClientOriginalName() === '') {
            throw new InvalidArgumentException('No se recibió ningún archivo de base de datos.');
        }

        $tmpPath = $file->getRealPath();
        $size = is_file($tmpPath) ? (int) filesize($tmpPath) : $file->getSize();
        if ($size <= 16 || $size > $maxBytes) {
            $maxMb = (int) round($maxBytes / (1024 * 1024));
            throw new InvalidArgumentException("El archivo de base de datos excede {$maxMb} MB o es inválido.");
        }

        $magic = (string) @file_get_contents($tmpPath, false, null, 0, 16);
        if ($magic !== "SQLite format 3\0") {
            throw new InvalidArgumentException('El archivo no tiene una cabecera válida de SQLite 3.');
        }
    }
}
