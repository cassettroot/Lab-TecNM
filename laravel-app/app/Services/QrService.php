<?php

namespace App\Services;

class QrService
{
    public static function getUploadPhotosDir(): string
    {
        $dir = DatabaseService::getStaticDir() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'photos';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public static function getUploadQrsDir(): string
    {
        $dir = DatabaseService::getStaticDir() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'qrs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public static function getUploadDocsDir(): string
    {
        $dir = DatabaseService::getStaticDir() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Genera un archivo PNG de código QR localmente y devuelve [rutaRelativa, contenido].
     */
    public static function generateQr(string $tableName, int $recordId, ?string $customContent = null): array
    {
        $content = ($customContent !== null && trim($customContent) !== '')
            ? trim($customContent)
            : 'LAB-' . strtoupper($tableName) . '-' . $recordId;

        $filename = "qr_{$tableName}_{$recordId}.png";
        $filepath = self::getUploadQrsDir() . DIRECTORY_SEPARATOR . $filename;

        $pngBytes = QrEncoder::renderPngBytes($content, 10, 4);
        if ($pngBytes !== null) {
            @file_put_contents($filepath, $pngBytes);
        }

        return ["/static/uploads/qrs/{$filename}", $content];
    }
}
