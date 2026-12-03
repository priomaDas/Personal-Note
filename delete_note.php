
<?php

session_start();

header("Content-Type: application/json");

// Check login
if (!isset($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit;
}

// Get Note ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid note ID."
    ]);

    exit;
}

// Include files

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/Note.php";


try {

    // Database connection
    $database = new Database();
    $conn = $database->connect();

    if (!$conn) {
        throw new Exception("Database connection failed.");
    }

    // Create Note object
    $note = new Note($conn);

    $user_id = $_SESSION['user_id'];

    // Delete user's own note
    $deleted = $note->delete($id, $user_id);

    if ($deleted) {

        echo json_encode([
            "success" => true,
            "message" => "Note deleted successfully."
        ]);

    } else {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Note not found or unauthorized."
        ]);
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);
}

?>
