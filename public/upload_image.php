<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
$lockFile   = __DIR__ . '/../storage/install.lock';

if (!file_exists($configFile) || !file_exists($lockFile)) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'CMS is not installed.']);
    exit;
}

require_once __DIR__ . '/../src/auth.php';

startAppSession();

$user = currentUser();

if (!$user || !canManageArticles()) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'You are not allowed to upload images.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid request method.']);
    exit;
}

if (!isset($_FILES['file'])) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No file uploaded.']);
    exit;
}

$file = $_FILES['file'];

if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Upload failed.']);
    exit;
}

$maxSize = 5 * 1024 * 1024; // 5 MB
if (($file['size'] ?? 0) > $maxSize) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'File is too large. Maximum size is 5 MB.']);
    exit;
}

$tmpPath = $file['tmp_name'] ?? '';
if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid uploaded file.']);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($tmpPath);

$allowedMimeTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

if (!isset($allowedMimeTypes[$mimeType])) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Only JPG, PNG, GIF and WEBP files are allowed.']);
    exit;
}

$extension = $allowedMimeTypes[$mimeType];
$uploadDir = __DIR__ . '/assets/uploads';

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Upload directory could not be created.']);
    exit;
}

$baseName = pathinfo((string)($file['name'] ?? 'image'), PATHINFO_FILENAME);
$baseName = preg_replace('/[^A-Za-z0-9_-]/', '_', $baseName);
$baseName = trim((string)$baseName, '_');

if ($baseName === '') {
    $baseName = 'image';
}

$uniqueName = $baseName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
$targetPath = $uploadDir . '/' . $uniqueName;

if (!move_uploaded_file($tmpPath, $targetPath)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Uploaded file could not be saved.']);
    exit;
}

header('Content-Type: application/json');
echo json_encode([
    'location' => 'assets/uploads/' . $uniqueName
]);