
<?php

session_start();

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/Note.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    die("Database connection failed.");
}

$note = new Note($conn);

$user_id = $_SESSION['user_id'];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    die("Invalid note ID.");
}

// Get only the logged-in user's note
$existingNote = $note->getById($id, $user_id);

if (!$existingNote) {
    http_response_code(404);
    die("Note not found.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST['title'] ?? "");
    $content = trim($_POST['content'] ?? "");

    if ($title === "") {

        $error = "Title is required.";

    } elseif (mb_strlen($title) > 200) {

        $error = "Title cannot exceed 200 characters.";

    } else {

        try {

            $note->update(
                $id,
                $user_id,
                $title,
                $content
            );

            header("Location: dashboard.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = "Unable to update note.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Note</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<div class="container">

    <h2>Edit Your Note</h2>

    <?php if (!empty($error)): ?>

        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <form method="POST">

        <label>Note Title</label>

        <input
            type="text"
            name="title"
            value="<?= htmlspecialchars($existingNote['title']) ?>"
            maxlength="200"
            required
        >

        <label>Note Content</label>

        <textarea
            name="content"
            rows="8"
        ><?= htmlspecialchars($existingNote['content'] ?? '') ?></textarea>

        <button type="submit">
            Update Note
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
