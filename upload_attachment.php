
<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Invalid request.");
}

$user_id = $_SESSION['user_id'];

$note_id = filter_input(
    INPUT_POST,
    'note_id',
    FILTER_VALIDATE_INT
);

if (!$note_id || $note_id <= 0) {
    exit("Invalid note.");
}

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    exit("Database connection failed.");
}

// Verify note ownership
$stmt = $conn->prepare(
    "SELECT id FROM notes WHERE id = ? AND user_id = ?"
);

$stmt->execute([$note_id, $user_id]);

if (!$stmt->fetch()) {
    http_response_code(403);
    exit("You cannot upload to this note.");
}

// Check file upload
if (!isset($_FILES['attachment'])) {
    exit("Please select a file.");
}

$file = $_FILES['attachment'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    exit("File upload failed.");
}

// Maximum size: 5 MB
$maxSize = 5 * 1024 * 1024;

if ($file['size'] > $maxSize) {
    exit("File size must be under 5 MB.");
}

// Allowed MIME types
$allowedTypes = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$finfo = new finfo(FILEINFO_MIME_TYPE);

$mimeType = $finfo->file($file['tmp_name']);

if (!isset($allowedTypes[$mimeType])) {
    exit("Only PDF and image files are allowed.");
}

// Generate random filename
$extension = $allowedTypes[$mimeType];

$newFileName = bin2hex(random_bytes(16))
             . "." . $extension;

$uploadDir = __DIR__ . "/../storage/uploads/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$destination = $uploadDir . $newFileName;

if (!move_uploaded_file(
    $file['tmp_name'],
    $destination
)) {
    exit("Unable to save file.");
}

try {

    $sql = "INSERT INTO note_attachments
            (note_id, file_name, file_path)
            VALUES (?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        $note_id,
        basename($file['name']),
        $newFileName
    ]);

    header("Location: ../dashboard.php");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    if (is_file($destination)) {
        unlink($destination);
    }

    http_response_code(500);
    exit("Unable to save attachment.");

}

?>
