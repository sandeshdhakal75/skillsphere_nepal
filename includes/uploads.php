<?php
declare(strict_types=1);

function store_uploaded_image(array $file, string $directoryName, int $maxBytes = 5242880): ?string {
    if (!preg_match('/^[a-z][a-z0-9_-]*$/', $directoryName)) {
        throw new RuntimeException('Invalid image destination.');
    }
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid image upload.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please choose the image again.');
    }
    if (!isset($file['tmp_name'], $file['size']) || (int)$file['size'] < 1 || (int)$file['size'] > $maxBytes) {
        throw new RuntimeException('The image exceeds the allowed file size.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPEG, PNG, or WebP image.');
    }
    $dimensions = getimagesize($file['tmp_name']);
    if (!$dimensions || $dimensions[0] > 8000 || $dimensions[1] > 8000 || $dimensions[0] * $dimensions[1] > 30000000) {
        throw new RuntimeException('The image is invalid or its dimensions are too large.');
    }

    $directory = __DIR__ . '/../uploads/' . $directoryName;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The image directory could not be created.');
    }
    if (!is_writable($directory)) {
        throw new RuntimeException('The image directory is not writable by PHP.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }
    return 'uploads/' . $directoryName . '/' . $filename;
}

function remove_uploaded_image(?string $relativePath, string $directoryName): void {
    if (!preg_match('/^[a-z][a-z0-9_-]*$/', $directoryName)) return;
    $prefix = 'uploads/' . $directoryName . '/';
    if (!$relativePath || substr($relativePath, 0, strlen($prefix)) !== $prefix) return;

    $base = realpath(__DIR__ . '/../uploads/' . $directoryName);
    $file = realpath(__DIR__ . '/../' . $relativePath);
    if ($base && $file && strpos($file, $base . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        unlink($file);
    }
}
