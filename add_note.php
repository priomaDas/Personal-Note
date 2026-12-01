
<?php

session_start();

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/Note.php";

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Database connection
$database = new Database();
$conn = $database->connect();

if (!$conn) {
    die("Database connection failed.");
}

// Create Note object
$note = new Note($conn);

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST['title'] ?? "");
    $content = trim($_POST['content'] ?? "");

    // Validate title
    if ($title === "") {

        $error = "Note title is required.";

    } elseif (mb_strlen($title) > 200) {

        $error = "Title cannot exceed 200 characters.";

    } else {

        $user_id = $_SESSION['user_id'];

        try {

            if ($note->create($user_id, $title, $content)) {

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Unable to create note. Please try again.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Something went wrong. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create New Note | Personal Notes</title>

    <link rel="stylesheet" href="style.css">

</head>

<body class="add-note-page">

    <div class="container">

        <div class="add-note-box">

            <!-- Page Heading -->
            <h2>Create New Note</h2>

            <!-- Intro Section -->
            <div class="note-intro">

                <span class="note-icon">✿</span>

                <p>Capture your thoughts, one note at a time.</p>

            </div>

            <!-- Error Message -->
            <?php if (!empty($error)): ?>

                <div class="error">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <!-- Add Note Form -->
            <form method="POST" action="">

                <!-- Note Title -->
                <label for="title">
                    ✧ Note Title
                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    placeholder="Give your note a beautiful title..."
                    maxlength="200"
                    value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                    required
                >


                <!-- Note Content -->
                <label for="content">
                    ✧ Note Content
                </label>

                <textarea
                    id="content"
                    name="content"
                    placeholder="Write your thoughts, ideas and memories here..."
                    rows="8"
                ><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>


                <!-- Save Button -->
                <button type="submit">
                    ✧ Save My Note
                </button>

            </form>


            <!-- Back to Dashboard -->
            <a href="dashboard.php" class="back-dashboard">
                ← Back to Dashboard
            </a>

        </div>

    </div>

</body>

</html>
