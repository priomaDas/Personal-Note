
<?php

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

$database = new Database();
$conn = $database->connect();

if (!$conn) {
    die("Unable to connect to database.");
}

$user_id = $_SESSION['user_id'];

try {

    // Fetch only logged-in user's notes
    $sql = "SELECT
                n.id,
                n.title,
                n.content,
                c.category_name,
                n.created_at,
                n.updated_at
            FROM notes n
            LEFT JOIN categories c
                ON n.category_id = c.id
            WHERE n.user_id = ?
            ORDER BY n.created_at DESC";

    $stmt = $conn->prepare($sql);

    $stmt->execute([$user_id]);

    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // CSV headers
    header("Content-Type: text/csv; charset=UTF-8");

    header(
        'Content-Disposition: attachment; filename="my_notes.csv"'
    );

    header("Cache-Control: no-store, no-cache");

    $output = fopen("php://output", "w");

    // UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");

    // CSV column headings
    fputcsv($output, [
        'Note ID',
        'Title',
        'Content',
        'Category',
        'Created At',
        'Updated At'
    ]);

    // Write notes
    foreach ($notes as $row) {

        $values = [
            $row['id'],
            $row['title'],
            $row['content'],
            $row['category_name'] ?? 'Uncategorized',
            $row['created_at'],
            $row['updated_at']
        ];

        // Reduce CSV formula injection risk
        foreach ($values as &$value) {

            $value = (string)($value ?? '');

            if (preg_match('/^[\s]*[=+\-@]/', $value)) {
                $value = "'" . $value;
            }
        }

        unset($value);

        fputcsv($output, $values);
    }

    fclose($output);
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Unable to export notes. Please try again.");

}

?>
