
<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../User.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false]);
    exit;
}

$theme = $_POST['theme'] ?? '';

if (!in_array($theme, ['light', 'dark'], true)) {
    http_response_code(400);
    echo json_encode(["success" => false]);
    exit;
}

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    http_response_code(500);
    echo json_encode(["success" => false]);
    exit;
}

$user = new User($conn);

try {

    $result = $user->updateTheme(
        $_SESSION['user_id'],
        $theme
    );

    if ($result) {

        echo json_encode([
            "success" => true,
            "theme" => $theme
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "success" => false
        ]);
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false
    ]);

}

?>
