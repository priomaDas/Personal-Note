
<?php

class Note {

    private $conn;

    // Constructor
    public function __construct($db) {
        $this->conn = $db;
    }


    // 1. CREATE NOTE
    public function create($user_id, $title, $content, $category_id = null) {

        $sql = "INSERT INTO notes
                (user_id, category_id, title, content)
                VALUES (:user_id, :category_id, :title, :content)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':user_id' => $user_id,
            ':category_id' => $category_id,
            ':title' => $title,
            ':content' => $content
        ]);
    }


    // 2. READ ALL NOTES + SEARCH + CATEGORY FILTER
    public function getByUser($user_id, $search = "", $category_id = "") {

        $sql = "SELECT notes.*, categories.category_name
                FROM notes

                LEFT JOIN categories
                ON notes.category_id = categories.id
                AND categories.user_id = notes.user_id

                WHERE notes.user_id = :user_id";

        $params = [
            ':user_id' => $user_id
        ];

        // Search by title or content
        if ($search !== "") {

            $sql .= " AND (
                        notes.title LIKE :search_title
                        OR notes.content LIKE :search_content
                      )";

            $params[':search_title'] = "%" . $search . "%";

            $params[':search_content'] = "%" . $search . "%";
        }


        // Filter by category
        if ($category_id !== "" && $category_id !== null) {

            $sql .= " AND notes.category_id = :category_id";

            $params[':category_id'] = $category_id;
        }


        // Latest notes first
        $sql .= " ORDER BY notes.created_at DESC";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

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


    // 6. GET USER CATEGORIES
    public function getCategoriesByUser($user_id) {

        $sql = "SELECT * FROM categories
                WHERE user_id = :user_id
                ORDER BY category_name ASC";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':user_id' => $user_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // 7. CHECK CATEGORY OWNERSHIP
    public function categoryBelongsToUser($category_id, $user_id) {

        $sql = "SELECT id FROM categories
                WHERE id = :category_id
                AND user_id = :user_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':category_id' => $category_id,
            ':user_id' => $user_id
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }


    // 8. GET PAGINATED NOTES
    public function getPaginatedNotes(
        $user_id,
        $search = "",
        $category_id = null,
        $limit = 10,
        $offset = 0
    ) {

        $sql = "SELECT notes.*, categories.category_name
                FROM notes

                LEFT JOIN categories
                ON notes.category_id = categories.id
                AND categories.user_id = notes.user_id

                WHERE notes.user_id = :user_id";

        $params = [
            ':user_id' => $user_id
        ];


        // Search by title or content
        if ($search !== "") {

            $sql .= " AND (
                        notes.title LIKE :search_title
                        OR notes.content LIKE :search_content
                      )";

            $params[':search_title'] = "%" . $search . "%";

            $params[':search_content'] = "%" . $search . "%";
        }


        // Category filter
        if ($category_id !== null && $category_id !== "") {

            $sql .= " AND notes.category_id = :category_id";

            $params[':category_id'] = $category_id;
        }


        // Latest notes first
        $sql .= " ORDER BY notes.created_at DESC
                  LIMIT :limit OFFSET :offset";


        $stmt = $this->conn->prepare($sql);


        // Bind search and category parameters
        foreach ($params as $key => $value) {

            $stmt->bindValue($key, $value);

        }


        // Bind LIMIT and OFFSET as integers
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);

        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);


        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // 9. COUNT TOTAL NOTES
    public function countPaginatedNotes(
        $user_id,
        $search = "",
        $category_id = null
    ) {

        $sql = "SELECT COUNT(*)
                FROM notes
                WHERE user_id = :user_id";

        $params = [
            ':user_id' => $user_id
        ];


        // Search by title or content
        if ($search !== "") {

            $sql .= " AND (
                        title LIKE :search_title
                        OR content LIKE :search_content
                      )";

            $params[':search_title'] = "%" . $search . "%";

            $params[':search_content'] = "%" . $search . "%";
        }


        // Category filter
        if ($category_id !== null && $category_id !== "") {

            $sql .= " AND category_id = :category_id";

            $params[':category_id'] = $category_id;
        }


        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

}

?>
