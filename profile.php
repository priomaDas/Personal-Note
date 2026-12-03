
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

// Get existing user information
$userData = $user->getById($user_id);

if (!$userData) {
    die("User not found.");
}

// Default values
$name = $userData['name'];
$email = $userData['email'];

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? "");
    $email = trim($_POST['email'] ?? "");

    // Name validation
    if ($name === "") {
        $errors[] = "Name is required.";
    }

    // Email validation
    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }

    if (strlen($name) > 100) {
        $errors[] = "Name is too long.";
    }

    if (strlen($email) > 150) {
        $errors[] = "Email is too long.";
    }

    if (empty($errors)) {

        try {

            $result = $user->updateProfile(
                $user_id,
                $name,
                $email
            );

            if ($result === "email_exists") {

                $errors[] = "This email is already registered.";

            } elseif ($result) {

                // Update session information
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                $success = "Profile updated successfully!";

            } else {

                $errors[] = "Unable to update profile.";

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

    <title>My Profile</title>

    <link rel="stylesheet"
          href="style.css">

</head>

<body>

<div class="container">

    <h2>My Profile</h2>

    <p>Update your personal information.</p>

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

        <label>Full Name</label>

        <input
            type="text"
            name="name"
            value="<?= htmlspecialchars($name) ?>"
            maxlength="100"
            required
        >

        <label>Email Address</label>

        <input
            type="email"
            name="email"
            value="<?= htmlspecialchars($email) ?>"
            maxlength="150"
            required
        >

        <button type="submit">
            Update Profile
        </button>

    </form>

    <br>

    <a href="change_password.php">
        Change Password
    </a>

    <br><br>

    <a href="dashboard.php">
        Back to Dashboard
    </a>

</div>

</body>

</html>
