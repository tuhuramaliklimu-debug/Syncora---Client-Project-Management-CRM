<?php
// app/helpers/FileUpload.php — Validated private file storage (outside public/)
//
// Files are saved under ROOT/storage/uploads/<folder>/ with random names and are
// only served through an authorised controller action (see send()).

class FileUpload {
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /** Allowed extension => accepted MIME types (as detected by finfo, not the browser). */
    public const ALLOWED = [
        'pdf'  => ['application/pdf'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'txt'  => ['text/plain'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv'],
        'doc'  => ['application/msword', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls'  => ['application/vnd.ms-excel', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/CDFV2'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ];

    /** Types a browser may display inline (never SVG/HTML, which could run script). */
    public const INLINE_MIMES = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    public static function storageRoot(): string {
        return dirname(__DIR__, 2) . '/storage/uploads';
    }

    public static function acceptAttribute(): string {
        return '.' . implode(',.', array_keys(self::ALLOWED));
    }

    /**
     * Validate and store one entry from $_FILES.
     *
     * @return array|null  null when no file was chosen; otherwise
     *                     ['original_name', 'stored_name', 'path', 'size', 'mime']
     * @throws InvalidArgumentException with a user-facing message when the file is rejected
     */
    public static function store(?array $file, string $folder, int $maxBytes = self::MAX_BYTES): ?array {
        $limit = round($maxBytes / 1048576) . ' MB';
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('The file is larger than ' . $limit . '.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new InvalidArgumentException('The attachment could not be uploaded. Please try again.');
        }

        $size = (int)$file['size'];
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException('The file must be between 1 byte and ' . $limit . '.');
        }

        $originalName = self::cleanName((string)($file['name'] ?? 'attachment'));
        $extension    = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$extension])) {
            throw new InvalidArgumentException('Allowed file types: ' . implode(', ', array_keys(self::ALLOWED)) . '.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!in_array($mime, self::ALLOWED[$extension], true)) {
            throw new InvalidArgumentException('The file content does not match its .' . $extension . ' extension.');
        }

        $directory = self::storageRoot() . '/' . $folder;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Upload directory could not be created.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $storedName)) {
            throw new RuntimeException('Uploaded file could not be saved.');
        }

        return [
            'original_name' => $originalName,
            'stored_name'   => $storedName,
            'path'          => $folder . '/' . $storedName,
            'size'          => $size,
            'mime'          => $mime,
        ];
    }

    public static function delete(string $relativePath): void {
        $absolute = self::resolve($relativePath);
        if ($absolute !== null) {
            @unlink($absolute);
        }
    }

    /**
     * Stream a stored file as a download, or inline when asked and the type is in INLINE_MIMES.
     * Caller must have authorised access.
     */
    public static function send(string $relativePath, string $downloadName, string $mime, bool $inline = false): void {
        $absolute = self::resolve($relativePath);
        if ($absolute === null) {
            http_response_code(404);
            exit('File not found.');
        }

        $asciiName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) ?: 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($absolute));
        $disposition = $inline && in_array($mime, self::INLINE_MIMES, true) ? 'inline' : 'attachment';
        header("Content-Disposition: $disposition; filename=\"$asciiName\"; filename*=UTF-8''" . rawurlencode($downloadName));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($absolute);
        exit;
    }

    /**
     * Absolute path for a stored relative path, or null if it escapes storage or does not exist.
     */
    private static function resolve(string $relativePath): ?string {
        $root     = realpath(self::storageRoot());
        $absolute = realpath(self::storageRoot() . '/' . $relativePath);
        if ($root === false || $absolute === false || !is_file($absolute)) {
            return null;
        }
        return str_starts_with($absolute, $root . DIRECTORY_SEPARATOR) ? $absolute : null;
    }

    private static function cleanName(string $name): string {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);
        return $name !== '' ? mb_substr($name, -150) : 'attachment';
    }
}
