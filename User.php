
<?php

require_once __DIR__ . "/config/database.php";

class User {

    private $conn;

    // ========================================
    // CONSTRUCTOR
    // ========================================

    public function __construct($db) {
        $this->conn = $db;
    }


    // ========================================
    // CHECK EMAIL EXISTS
    // ========================================

    public function emailExists($email) {

        $sql = "SELECT id FROM users WHERE email = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$email]);

        return $stmt->fetch() !== false;
    }


    // ========================================
    // REGISTER USER
    // ========================================

    public function register($name, $email, $password) {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "INSERT INTO users (name, email, password)
                VALUES (?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $name,
            $email,
            $hashedPassword
        ]);
    }


    // ========================================
    // LOGIN METHOD
    // ========================================

    public function login($email, $password) {

        $sql = "SELECT * FROM users WHERE email = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }

        return false;
    }


    // ========================================
    // STEP 15: GET USER INFORMATION
    // ========================================

    public function getById($id) {

        $sql = "SELECT id, name, email, created_at
                FROM users
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // ========================================
    // STEP 15: CHECK EMAIL BELONGS TO ANOTHER USER
    // ========================================

    public function emailExistsForOtherUser($email, $id) {

        $sql = "SELECT id FROM users
                WHERE email = ? AND id != ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            $email,
            $id
        ]);

        return $stmt->fetch() !== false;
    }


    // ========================================
    // STEP 15: UPDATE PROFILE
    // ========================================

    public function updateProfile($id, $name, $email) {

        // Check duplicate email
        if ($this->emailExistsForOtherUser($email, $id)) {

            return "email_exists";
        }

        $sql = "UPDATE users
                SET name = ?, email = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $name,
            $email,
            $id
        ]);
    }


    // ========================================
    // STEP 15: CHANGE PASSWORD
    // ========================================

    public function changePassword(
        $id,
        $currentPassword,
        $newPassword
    ) {

        // Get current password
        $sql = "SELECT password
                FROM users
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }


        // Verify Current Password
        if (!password_verify(
            $currentPassword,
            $user['password']
        )) {

            return false;
        }


        // Hash New Password
        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );


        // Update Password
        $sql = "UPDATE users
                SET password = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $hashedPassword,
            $id
        ]);
    }


    // ========================================
    // STEP 16: GET USER THEME
    // ========================================

    public function getTheme($user_id) {

        $sql = "SELECT theme
                FROM users
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([$user_id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ? $result['theme'] : 'light';
    }


    // ========================================
    // STEP 16: UPDATE USER THEME
    // ========================================

    public function updateTheme($user_id, $theme) {

        // Validate theme
        if (!in_array($theme, ['light', 'dark'], true)) {

            return false;
        }

        $sql = "UPDATE users
                SET theme = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            $theme,
            $user_id
        ]);
    }

}

?>
