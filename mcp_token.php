
<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Create CSRF token
if (empty($_SESSION['mcp_csrf_token'])) {
    $_SESSION['mcp_csrf_token'] = bin2hex(random_bytes(32));
}

$database = new Database();
$db = $database->connect();

if (!$db) {
    die("Database connection failed.");
}

$message = "";
$generatedToken = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['mcp_csrf_token'], $csrf)) {
        die("Invalid request.");
    }

    // Generate secure random token
    $generatedToken = bin2hex(random_bytes(32));

    // Store only SHA-256 hash
    $tokenHash = hash('sha256', $generatedToken);

    $userId = $_SESSION['user_id'];

    // Token expires after 24 hours
    $expiresAt = date(
        'Y-m-d H:i:s',
        time() + (24 * 60 * 60)
    );

    $sql = "INSERT INTO mcp_tokens
            (user_id, token_hash, expires_at)
            VALUES (?, ?, ?)";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        $userId,
        $tokenHash,
        $expiresAt
    ]);

    $message = "MCP Token generated successfully!";

    // Rotate CSRF token
    $_SESSION['mcp_csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MCP Token Generator</title>
</head>

<body>

    <h2>MCP Access Token</h2>

    <?php if ($message): ?>
        <p style="color:green;">
            <?= htmlspecialchars($message) ?>
        </p>

        <p>Copy your token now. It will not be shown again.</p>

        <textarea rows="4" cols="65" readonly><?= htmlspecialchars($generatedToken) ?></textarea>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['mcp_csrf_token']) ?>"
        >

        <button type="submit">Generate MCP Token</button>

    </form>

</body>
</html>
