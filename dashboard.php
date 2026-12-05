
<?php

// ========================================
// 0. ERROR CONFIGURATION
// ========================================

require_once __DIR__ . "/config/error.php";


// ========================================
// 1. AUTHENTICATION
// ========================================

require_once __DIR__ . "/includes/auth.php";


// ========================================
// 2. DATABASE CONNECTION
// ========================================

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/Note.php";

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    http_response_code(500);
    die("Something went wrong. Please try again later.");
}

$note = new Note($conn);

$user_id = $_SESSION['user_id'];

$error = "";


// ========================================
// 3. SEARCH
// ========================================

$search = trim($_GET['search'] ?? '');


// ========================================
// 4. CATEGORY FILTER
// ========================================

$category_id = $_GET['category_id'] ?? '';

if ($category_id !== '') {

    $validated_category = filter_var(
        $category_id,
        FILTER_VALIDATE_INT
    );

    if (
        $validated_category === false ||
        $validated_category <= 0 ||
        !$note->categoryBelongsToUser($validated_category, $user_id)
    ) {

        $category_id = "";

    } else {

        $category_id = $validated_category;

    }
}


// ========================================
// 5. PAGINATION SETTINGS
// ========================================

$limit = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($page === false || $page === null || $page < 1) {
    $page = 1;
}


// ========================================
// 6. FETCH CATEGORIES
// ========================================

try {

    $categories = $note->getCategoriesByUser($user_id);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $categories = [];

    $error = "Unable to load categories. Please try again.";

}


// ========================================
// 7. FETCH NOTES + PAGINATION
// ========================================

$total_notes = 0;
$total_pages = 1;
$offset = 0;
$notes = [];

try {

    $total_notes = $note->countPaginatedNotes(
        $user_id,
        $search,
        $category_id
    );

    $total_pages = max(
        1,
        (int) ceil($total_notes / $limit)
    );

    if ($page > $total_pages) {
        $page = $total_pages;
    }

    $offset = ($page - 1) * $limit;

    $notes = $note->getPaginatedNotes(
        $user_id,
        $search,
        $category_id,
        $limit,
        $offset
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    $notes = [];
    $total_notes = 0;
    $total_pages = 1;
    $page = 1;
    $offset = 0;

    $error = "Unable to load notes. Please try again.";

}


// ========================================
// 8. FETCH ATTACHMENTS
// ========================================

$attachmentsByNote = [];

try {

    $attachmentStmt = $conn->prepare(
        "SELECT
            a.id,
            a.note_id,
            a.file_name
         FROM note_attachments a
         INNER JOIN notes n
            ON a.note_id = n.id
         WHERE n.user_id = ?"
    );

    $attachmentStmt->execute([$user_id]);

    $allAttachments = $attachmentStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($allAttachments as $attachment) {

        $attachmentsByNote[$attachment['note_id']][] = $attachment;

    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $error = "Unable to load attachments.";

}


// ========================================
// 9. PAGINATION URL
// ========================================

$queryParams = $_GET;

unset($queryParams['page']);

$baseUrl = '?' . http_build_query($queryParams);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Personal Notes</title>

    <link rel="stylesheet" href="style.css">

</head>


<body class="dashboard-page light-theme">

<div class="dashboard-container">


    <!-- ================================= -->
    <!-- NAVBAR -->
    <!-- ================================= -->

    <nav class="dashboard-navbar">

        <a href="dashboard.php" class="brand">

            <span class="brand-icon">✿</span>

            NoteNest

        </a>


        <div class="navbar-actions">


            <!-- DARK MODE TOGGLE -->

            <button
                type="button"
                id="theme-toggle"
                class="theme-toggle"
            >

                🌙 Dark Mode

            </button>


            <!-- PROFILE -->

            <a href="profile.php" class="profile-btn">

                ♡ My Profile

            </a>


            <!-- CHANGE PASSWORD -->

            <a href="change_password.php" class="password-btn">

                🔒 Change Password

            </a>


            <!-- LOGOUT -->

            <a href="logout.php" class="logout-btn">

                Logout ↗

            </a>

        </div>

    </nav>


    <!-- ================================= -->
    <!-- MAIN DASHBOARD -->
    <!-- ================================= -->

    <main class="dashboard-main">


        <!-- WELCOME SECTION -->

        <section class="welcome-section">

            <div>

                <p class="welcome-label">

                    YOUR PERSONAL SPACE

                </p>


                <h1>

                    Welcome back,

                    <?= htmlspecialchars($_SESSION['user_name']); ?>

                    ✨

                </h1>


                <p class="welcome-description">

                    Keep your thoughts organized and your memories safe.

                </p>


                <p class="user-email">

                    ✉

                    <?= htmlspecialchars($_SESSION['user_email']); ?>

                </p>

            </div>

        </section>


        <!-- ================================= -->
        <!-- STATISTICS -->
        <!-- ================================= -->

        <section class="stats-section">

            <div class="stats-card">

                <div class="stats-icon">📝</div>

                <div>

                    <p>Total Notes</p>

                    <h2 id="total-notes-count">

                        <?= $total_notes; ?>

                    </h2>

                </div>

            </div>

        </section>


        <!-- ================================= -->
        <!-- NOTES SECTION -->
        <!-- ================================= -->

        <section class="notes-section">


            <!-- SECTION HEADING -->

            <div class="section-heading">

                <div>

                    <h2>My Personal Notes</h2>

                    <p>Your thoughts, all in one place.</p>

                </div>


                <!-- DASHBOARD ACTIONS -->

                <div class="dashboard-actions">


                    <!-- CSV EXPORT BUTTON -->

                    <a
                        href="export_notes.php"
                        class="export-btn"
                    >

                        ↓ Export CSV

                    </a>


                    <!-- CREATE NEW NOTE BUTTON -->

                    <a
                        href="add_note.php"
                        class="add-note-btn"
                    >

                        + Create New Note

                    </a>

                </div>

            </div>


            <!-- ================================= -->
            <!-- SEARCH AND CATEGORY FILTER -->
            <!-- ================================= -->

            <div class="search-filter-box">

                <form method="GET" action="dashboard.php">


                    <input
                        type="text"
                        name="search"
                        placeholder="Search your notes..."
                        value="<?= htmlspecialchars($search); ?>"
                    >


                    <select name="category_id">

                        <option value="">

                            All Categories

                        </option>


                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int)$category['id']; ?>"
                                <?= (string)$category_id === (string)$category['id']
                                    ? 'selected' : ''; ?>
                            >

                                <?= htmlspecialchars($category['category_name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>


                    <button type="submit" class="search-btn">

                        🔍 Search / Filter

                    </button>


                    <a href="dashboard.php" class="reset-btn">

                        ↻ Reset

                    </a>

                </form>

            </div>


            <!-- ================================= -->
            <!-- SEARCH RESULT INFORMATION -->
            <!-- ================================= -->

            <?php if ($search !== '' || $category_id !== ''): ?>

                <p class="search-result-info">

                    Showing

                    <span id="search-result-count">

                        <?= $total_notes; ?>

                    </span>

                    matching note(s).

                </p>

            <?php endif; ?>


            <!-- ERROR MESSAGE -->

            <?php if (!empty($error)): ?>

                <div class="error-message">

                    <?= htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>


            <!-- ================================= -->
            <!-- NOTES DISPLAY -->
            <!-- ================================= -->

            <?php if (!empty($notes)): ?>

                <div class="notes-grid" id="notes-grid">

                    <?php foreach ($notes as $row): ?>

                        <article
                            class="note-card"
                            id="note-<?= (int)$row['id']; ?>"
                        >


                            <!-- NOTE HEADER -->

                            <div class="note-card-header">

                                <span class="note-icon">

                                    📒

                                </span>


                                <span class="note-date">

                                    <?= htmlspecialchars($row['created_at']); ?>

                                </span>

                            </div>


                            <!-- NOTE TITLE -->

                            <h3>

                                <?= htmlspecialchars($row['title']); ?>

                            </h3>


                            <!-- CATEGORY -->

                            <p class="note-category">

                                ✿

                                <?= htmlspecialchars(
                                    $row['category_name'] ?? 'Uncategorized'
                                ); ?>

                            </p>


                            <!-- NOTE CONTENT -->

                            <p class="note-content">

                                <?= nl2br(
                                    htmlspecialchars($row['content'] ?? '')
                                ); ?>

                            </p>


                            <!-- ================================= -->
                            <!-- NOTE ACTIONS -->
                            <!-- ================================= -->

                            <div class="note-actions">


                                <!-- EDIT BUTTON -->

                                <a
                                    href="edit_note.php?id=<?= (int)$row['id']; ?>"
                                    class="edit-btn"
                                >

                                    ✎ Edit

                                </a>


                                <!-- AJAX DELETE BUTTON -->

                                <button
                                    type="button"
                                    class="delete-btn delete-note-btn"
                                    data-id="<?= (int)$row['id']; ?>"
                                >

                                    ♡ Delete

                                </button>


                            </div>


                            <!-- ================================= -->
                            <!-- FILE UPLOAD FORM -->
                            <!-- ================================= -->

                            <div class="attachment-section">

                                <h4>

                                    📎 Attach PDF or Image

                                </h4>


                                <form
                                    action="api/upload_attachment.php"
                                    method="POST"
                                    enctype="multipart/form-data"
                                    class="attachment-form"
                                >


                                    <!-- NOTE ID -->

                                    <input
                                        type="hidden"
                                        name="note_id"
                                        value="<?= (int)$row['id']; ?>"
                                    >


                                    <!-- FILE INPUT -->

                                    <input
                                        type="file"
                                        name="attachment"
                                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        required
                                    >


                                    <!-- UPLOAD BUTTON -->

                                    <button
                                        type="submit"
                                        class="upload-btn"
                                    >

                                        ↑ Upload File

                                    </button>


                                    <small>

                                        PDF, JPG, PNG and WEBP.
                                        Maximum size: 5 MB.

                                    </small>

                                </form>


                                <!-- ================================= -->
                                <!-- ATTACHMENT LIST -->
                                <!-- ================================= -->

                                <?php if (!empty($attachmentsByNote[$row['id']])): ?>

                                    <div class="attachment-list">

                                        <h4>

                                            Your Attached Files

                                        </h4>


                                        <?php foreach (
                                            $attachmentsByNote[$row['id']]
                                            as $file
                                        ): ?>

                                            <a
                                                href="download_attachment.php?id=<?= (int)$file['id']; ?>"
                                                class="attachment-link"
                                            >

                                                📄

                                                <?= htmlspecialchars($file['file_name']); ?>

                                                ↓

                                            </a>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>


                            </div>


                        </article>

                    <?php endforeach; ?>

                </div>


                <!-- ================================= -->
                <!-- PAGINATION -->
                <!-- ================================= -->

                <?php if ($total_pages > 1): ?>

                    <div class="pagination" id="pagination">


                        <!-- PREVIOUS BUTTON -->

                        <?php if ($page > 1): ?>

                            <a
                                href="<?= htmlspecialchars($baseUrl . '&page=' . ($page - 1)); ?>"
                                class="page-btn"
                            >

                                ← Previous

                            </a>

                        <?php endif; ?>


                        <!-- PAGE NUMBERS -->

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>

                            <a
                                href="<?= htmlspecialchars($baseUrl . '&page=' . $i); ?>"
                                class="page-btn <?= ($page == $i) ? 'active' : ''; ?>"
                            >

                                <?= $i; ?>

                            </a>

                        <?php endfor; ?>


                        <!-- NEXT BUTTON -->

                        <?php if ($page < $total_pages): ?>

                            <a
                                href="<?= htmlspecialchars($baseUrl . '&page=' . ($page + 1)); ?>"
                                class="page-btn"
                            >

                                Next →

                            </a>

                        <?php endif; ?>

                    </div>


                    <!-- PAGINATION INFORMATION -->

                    <p class="pagination-info" id="pagination-info">

                        Showing

                        <?= $offset + 1; ?>

                        -

                        <?= min($offset + $limit, $total_notes); ?>

                        of

                        <?= $total_notes; ?>

                        notes

                    </p>

                <?php endif; ?>


            <?php else: ?>


                <!-- ================================= -->
                <!-- EMPTY STATE -->
                <!-- ================================= -->

                <div class="empty-state" id="empty-state">

                    <div class="empty-icon">

                        📔

                    </div>


                    <?php if ($search !== '' || $category_id !== ''): ?>

                        <h3>No Matching Notes!</h3>


                        <p>

                            No notes found for your search or selected category.

                            Try another keyword or category.

                        </p>


                        <a href="dashboard.php" class="add-note-btn">

                            ↻ Show All Notes

                        </a>


                    <?php else: ?>

                        <h3>No Notes Yet!</h3>


                        <p>

                            Your personal space is waiting.

                            Create your first note today.

                        </p>


                        <a href="add_note.php" class="add-note-btn">

                            + Create Your First Note

                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


        </section>

    </main>


    <!-- ================================= -->
    <!-- FOOTER -->
    <!-- ================================= -->

    <footer class="dashboard-footer">

        <p>

            Made with ♥ for your thoughts.

        </p>


        <p>

            © 2026 Personal Notes Management System

        </p>

    </footer>


</div>


<!-- ================================= -->
<!-- JAVASCRIPT -->
<!-- ================================= -->

<script src="script.js"></script>


</body>

</html>
