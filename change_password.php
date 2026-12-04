
<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/User.php";

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    die("Database connection failed.");
}

$user = new User($conn);

$user_id = $_SESSION['user_id'];

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentPassword = $_POST['current_password'] ?? "";
    $newPassword = $_POST['new_password'] ?? "";
    $confirmPassword = $_POST['confirm_password'] ?? "";

    // Check empty fields
    if (
        $currentPassword === "" ||
        $newPassword === "" ||
        $confirmPassword === ""
    ) {
        $errors[] = "All fields are required.";
    }

    // Check new password length
    if (
        $newPassword !== "" &&
        strlen($newPassword) < 8
    ) {
        $errors[] = "New password must be at least 8 characters.";
    }

    // Confirm password
    if ($newPassword !== $confirmPassword) {
        $errors[] = "New passwords do not match.";
    }

    if (empty($errors)) {

        try {

            $result = $user->changePassword(
                $user_id,
                $currentPassword,
                $newPassword
            );

            if ($result) {

                $success = "Password changed successfully!";

            } else {

                $errors[] = "Current password is incorrect.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = "Something went wrong. Please try again.";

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

    <title>Change Password</title>

    <link rel="stylesheet"
          href="style.css">

</head>

<body>

<div class="container">

    <h2>Change Password</h2>

    <p>Keep your account secure with a strong password.</p>

    <?php if (!empty($success)): ?>

        <p style="color:green;">
            <?= htmlspecialchars($success) ?>
        </p>

    <?php endif; ?>

    <?php foreach ($errors as $error): ?>

        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endforeach; ?>

    <form method="POST">

        <label>Current Password</label>

        <input
            type="password"
            name="current_password"
            placeholder="Enter current password"
            required
        >

        <label>New Password</label>

        <input
            type="password"
            name="new_password"
            placeholder="Enter new password"
            minlength="8"
            required
        >

        <label>Confirm New Password</label>

        <input
            type="password"
            name="confirm_password"
            placeholder="Confirm new password"
            minlength="8"
            required
        >

        <button type="submit">
            Change Password
        </button>

    </form>

    <br>

    <a href="profile.php">
        Back to Profile
    </a>

    <br><br>

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</div>

</body>

</html>
