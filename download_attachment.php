
<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    http_response_code(500);
    exit("Database connection failed.");
}

$attachment_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$attachment_id || $attachment_id <= 0) {
    http_response_code(400);
    exit("Invalid attachment.");
}

// Check ownership through the note
$sql = "SELECT a.file_path, a.file_name
        FROM note_attachments a
        INNER JOIN notes n ON a.note_id = n.id
        WHERE a.id = ? AND n.user_id = ?";

$stmt = $conn->prepare($sql);

$stmt->execute([
    $attachment_id,
    $_SESSION['user_id']
]);

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    http_response_code(404);
    exit("Attachment not found.");
}

$fileName = basename($attachment['file_path']);

$filePath = __DIR__ . "/storage/uploads/" . $fileName;

if (!is_file($filePath)) {
    http_response_code(404);
    exit("File not found.");
}

$mime = mime_content_type($filePath);

$allowed = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (!in_array($mime, $allowed, true)) {
    http_response_code(403);
    exit("Invalid file type.");
}

header("Content-Type: " . $mime);

header(
    "Content-Disposition: attachment; filename=\""
    . preg_replace('/[^A-Za-z0-9._-]/', '_',
        $attachment['file_name'])
    . "\""
);

header("Content-Length: " . filesize($filePath));
header("X-Content-Type-Options: nosniff");

readfile($filePath);
exit;

?>
