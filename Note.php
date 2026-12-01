
<?php

class Note {

    private $conn;

    // Constructor
    public function __construct($db) {
        $this->conn = $db;
    }

    // 1. CREATE NOTE
    public function create($user_id, $title, $content) {

        $sql = "INSERT INTO notes (user_id, title, content)
                VALUES (:user_id, :title, :content)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':content' => $content
        ]);
    }

    // 2. READ ALL NOTES
    public function getByUser($user_id) {

        $sql = "SELECT * FROM notes
                WHERE user_id = :user_id
                ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':user_id' => $user_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. READ SINGLE NOTE
    public function getById($id, $user_id) {

        $sql = "SELECT * FROM notes
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 4. UPDATE NOTE
    public function update($id, $user_id, $title, $content) {

        $sql = "UPDATE notes
                SET title = :title,
                    content = :content
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':id' => $id,
            ':user_id' => $user_id
        ]);
    }

    // 5. DELETE NOTE
    public function delete($id, $user_id) {

        $sql = "DELETE FROM notes
                WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);

        return $stmt->rowCount() > 0;
    }

}
?>
