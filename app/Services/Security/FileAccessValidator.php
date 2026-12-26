<?php

namespace App\Services\Security;

use InvalidArgumentException;

class FileAccessValidator
{
    /**
     * Daftar ekstensi file kode yang diizinkan untuk diaudit
     */
    private const ALLOWED_EXTENSIONS = [
        'php', 'js', 'ts', 'jsx', 'tsx', 'vue', 
        'py', 'java', 'kt', 'go', 'rs', 'rb', 
        'cs', 'swift', 'dart', 'html', 'css', 
        'json', 'xml', 'yaml', 'yml', 'toml',
        'md', 'txt', 'sql', 'sh', 'bat'
    ];

    /**
     * Validasi apakah file aman untuk dibaca/diaudit
     * 
     * @throws InvalidArgumentException Jika file tidak aman
     */
    public static function validate(string $filePath, ?string $baseDirectory = null): string
    {
        // 1. Resolve real path (menghilangkan symlink dan ../)
        $realPath = realpath($filePath);
        
        if (!$realPath) {
            throw new InvalidArgumentException("File tidak ditemukan atau tidak dapat diakses: {$filePath}");
        }

        // 2. Pastikan file berada di dalam direktori yang diizinkan
        $allowedBase = $baseDirectory ?? base_path();
        $realBase = realpath($allowedBase);
        
        if (!$realBase || !str_starts_with($realPath, $realBase . DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException(
                "Akses ditolak: File berada di luar direktori yang diizinkan. " .
                "Diharapkan di: {$realBase}, Diterima: {$realPath}"
            );
        }

        // 3. Validasi ekstensi file
        $extension = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
        
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException(
                "Tipe file tidak diizinkan untuk audit: .{$extension}. " .
                "Ekstensi yang diizinkan: " . implode(', ', self::ALLOWED_EXTENSIONS)
            );
        }

        // 4. Validasi ukuran file (max 5MB untuk mencegah DoS)
        $fileSize = filesize($realPath);
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if ($fileSize > $maxSize) {
            throw new InvalidArgumentException(
                "Ukuran file terlalu besar: " . round($fileSize / 1024 / 1024, 2) . "MB. " .
                "Maksimal: 5MB"
            );
        }

        return $realPath;
    }

    /**
     * Validasi khusus untuk uploaded file (belum ada di disk permanen)
     */
    public static function validateUploaded(array $fileInfo): array
    {
        if (!isset($fileInfo['tmp_name'], $fileInfo['name'], $fileInfo['size'])) {
            throw new InvalidArgumentException("Format file upload tidak valid");
        }

        $extension = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException("Tipe file upload tidak diizinkan: .{$extension}");
        }

        if ($fileInfo['size'] > 5 * 1024 * 1024) {
            throw new InvalidArgumentException("Ukuran file upload melebihi batas 5MB");
        }

        // Verifikasi MIME type sesuai ekstensi (basic check)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($fileInfo['tmp_name']);
        
        // Izinkan text/* dan application/json, tolak binary/executable
        if (!str_starts_with($mimeType, 'text/') && $mimeType !== 'application/json') {
            throw new InvalidArgumentException(
                "Konten file tidak sesuai tipe teks. Terdeteksi: {$mimeType}"
            );
        }

        return $fileInfo;
    }
}