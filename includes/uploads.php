<?php
// Checks and saves uploaded photos.

const PICTURE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

// Returns an error message, or '' if the file is fine.
function pictureError(array $file, int $maxMegabytes = 2): string
{
    $wrongFile = 'Choose a JPG or PNG, up to ' . $maxMegabytes . ' MB.';

    if (!is_int($file['error'] ?? null) || $file['error'] !== UPLOAD_ERR_OK) {
        return $wrongFile;
    }
    if ($file['size'] > $maxMegabytes * 1024 * 1024 || pictureExtension($file['tmp_name']) === null) {
        return $wrongFile;
    }

    return '';
}

// Looks inside the file to find its real type. A file name can lie.
function pictureExtension(string $path): ?string
{
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

    return getimagesize($path) !== false ? (PICTURE_TYPES[$type] ?? null) : null;
}

// Saves the photo under a new random name and returns its path, for example
// uploads/profiles/4f1c....jpg. The visitor's own file name is never used.
function savePicture(array $file, string $folder): string
{
    // The folder may be missing, for example after downloading the project from GitHub.
    $fullFolder = BASE_PATH . '/uploads/' . $folder;
    if (!is_dir($fullFolder) && !mkdir($fullFolder, 0755, true) && !is_dir($fullFolder)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    $path = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . pictureExtension($file['tmp_name']);

    if (!move_uploaded_file($file['tmp_name'], BASE_PATH . '/' . $path)) {
        throw new RuntimeException('The photo could not be saved.');
    }

    return $path;
}

// PHP groups several uploaded files in an awkward way. This returns a simple list of files.
function uploadedFiles(string $name): array
{
    $group = $_FILES[$name] ?? null;
    if (!is_array($group['error'] ?? null)) {
        return [];
    }

    $files = [];
    foreach ($group['error'] as $index => $error) {
        if ($error !== UPLOAD_ERR_NO_FILE) {
            $files[] = ['error' => $error, 'size' => $group['size'][$index], 'tmp_name' => $group['tmp_name'][$index]];
        }
    }

    return $files;
}

// Deletes an uploaded photo from the disk. The sample photos in assets/images are never deleted.
function deletePicture(string $path): void
{
    if (preg_match('#^uploads/(profiles|properties)/[a-f0-9]{32}\.(jpg|png)$#D', $path) && is_file(BASE_PATH . '/' . $path)) {
        unlink(BASE_PATH . '/' . $path);
    }
}
