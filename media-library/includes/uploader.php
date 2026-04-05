<?php
// ============================================================
// includes/uploader.php — File Upload Handler
// ============================================================

defined('APP_ROOT') || require_once __DIR__ . '/../config/config.php';
require_once APP_ROOT . '/config/db.php';
require_once APP_ROOT . '/includes/functions.php';

class FileUploader
{
    private array $errors = [];

    public function upload(array $file, int $folderId, int $adminId, ?string $title = null, ?string $desc = null): array
    {
        $this->errors = [];

        // Basic upload error check
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->fail($this->uploadErrorMessage($file['error']));
        }

        // Size check
        if ($file['size'] > MAX_FILE_SIZE) {
            return $this->fail('File too large. Max allowed: ' . formatBytes(MAX_FILE_SIZE));
        }

        // Extension
        $origName  = $file['name'];
        $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // MIME type from file content (not client header)
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!isAllowedFile($mimeType, $extension)) {
            return $this->fail('File type not allowed: ' . $mimeType);
        }

        // Determine type
        $fileType = detectFileType($mimeType, $extension);

        // Build path
        $storedName  = uniqid('f_', true) . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $uploadPath  = buildUploadPath($folderId);
        $relativePath = 'folders/' . $folderId . '/' . $storedName;
        $fullPath    = $uploadPath . $storedName;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            return $this->fail('Failed to save file. Check permissions.');
        }

        // Persist to DB
        $fileId = Database::insert(
            'INSERT INTO files
                (folder_id, original_name, stored_name, file_path, file_type, mime_type, file_size, title, description, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $folderId,
                $origName,
                $storedName,
                $relativePath,
                $fileType,
                $mimeType,
                $file['size'],
                $title ?: pathinfo($origName, PATHINFO_FILENAME),
                $desc,
                $adminId,
            ]
        );

        logActivity('file_upload', 'file', $fileId, "Uploaded: {$origName} to folder #{$folderId}");

        return [
            'success' => true,
            'file_id' => $fileId,
            'message' => 'File uploaded successfully.',
            'file' => [
                'id'            => $fileId,
                'original_name' => $origName,
                'file_type'     => $fileType,
                'file_size'     => $file['size'],
                'file_path'     => $relativePath,
            ],
        ];
    }

    public function uploadMultiple(array $files, int $folderId, int $adminId): array
    {
        $results = [];
        // Normalize $_FILES array for multiple uploads
        $normalized = $this->normalizeFiles($files);
        foreach ($normalized as $file) {
            $results[] = $this->upload($file, $folderId, $adminId);
        }
        return $results;
    }

    private function normalizeFiles(array $files): array
    {
        $normalized = [];
        if (is_array($files['name'])) {
            for ($i = 0; $i < count($files['name']); $i++) {
                $normalized[] = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
            }
        } else {
            $normalized[] = $files;
        }
        return $normalized;
    }

    private function fail(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }

    private function uploadErrorMessage(int $code): string
    {
        return match($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum allowed size.',
            UPLOAD_ERR_PARTIAL  => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE  => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by PHP extension.',
            default => 'Unknown upload error.',
        };
    }
}
