<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Mcp\Server\Capability\Attribute\McpTool;
use Mcp\Server\Server;
use Mcp\Server\Transport\StdioTransport;

class PersonalNotesMcp
{
    private ?int $authenticatedUserId = null;

    /**
     * Authenticate MCP access token and identify its owner.
     */
    private function getAuthenticatedUserId(): int
    {
        if ($this->authenticatedUserId !== null) {
            return $this->authenticatedUserId;
        }

        // Load MCP environment variables.
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
        $dotenv->safeLoad();

        $token = $_ENV['MCP_ACCESS_TOKEN'] ?? '';

        if (!is_string($token) ||
            !preg_match('/^[a-f0-9]{64}$/', $token)) {
            throw new RuntimeException('MCP access token is missing or invalid.');
        }

        // Load database configuration.
        require_once dirname(__DIR__) . '/config/database.php';

        $database = new Database();
        $pdo = $database->connect();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection failed.');
        }

        // Verify token against its stored SHA-256 hash.
        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare(
            "SELECT user_id
             FROM mcp_tokens
             WHERE token_hash = ?
             AND expires_at > NOW()
             AND revoked_at IS NULL
             LIMIT 1"
        );

        $stmt->execute([$tokenHash]);

        $userId = $stmt->fetchColumn();

        if ($userId === false) {
            throw new RuntimeException('MCP authentication failed.');
        }

        $this->authenticatedUserId = (int) $userId;

        return $this->authenticatedUserId;
    }

    /**
     * Return a JSON-formatted response.
     */
    private function formatResponse(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    #[McpTool(
        name: 'ping',
        description: 'Check whether the Personal Notes MCP Server is running.'
    )]
    public function ping(): string
    {
        return 'Personal Notes MCP Server is running!';
    }

    #[McpTool(
        name: 'get_all_notes',
        description: 'Get all notes belonging to the authenticated user.'
    )]
    public function getAllNotes(): string
    {
        $userId = $this->getAuthenticatedUserId();

        require_once dirname(__DIR__) . '/config/database.php';

        $database = new Database();
        $pdo = $database->connect();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection failed.');
        }

        $stmt = $pdo->prepare(
            "SELECT
                n.id,
                n.title,
                n.content,
                n.category_id,
                c.category_name,
                n.created_at,
                n.updated_at
             FROM notes n
             LEFT JOIN categories c
                ON c.id = n.category_id
                AND c.user_id = n.user_id
             WHERE n.user_id = ?
             ORDER BY n.updated_at DESC"
        );

        $stmt->execute([$userId]);

        return $this->formatResponse($stmt->fetchAll());
    }

    #[McpTool(
        name: 'search_notes',
        description: 'Search the authenticated user notes by title or content.'
    )]
    public function searchNotes(string $searchTerm): string
    {
        $userId = $this->getAuthenticatedUserId();

        require_once dirname(__DIR__) . '/config/database.php';

        $database = new Database();
        $pdo = $database->connect();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection failed.');
        }

        $keyword = '%' . $searchTerm . '%';

        $stmt = $pdo->prepare(
            "SELECT
                n.id,
                n.title,
                n.content,
                c.category_name,
                n.created_at,
                n.updated_at
             FROM notes n
             LEFT JOIN categories c
                ON c.id = n.category_id
                AND c.user_id = n.user_id
             WHERE n.user_id = ?
             AND (n.title LIKE ? OR n.content LIKE ?)
             ORDER BY n.updated_at DESC"
        );

        $stmt->execute([$userId, $keyword, $keyword]);

        return $this->formatResponse($stmt->fetchAll());
    }

    #[McpTool(
        name: 'get_note_by_id',
        description: 'Get one note by ID belonging to the authenticated user.'
    )]
    public function getNoteById(int $noteId): string
    {
        $userId = $this->getAuthenticatedUserId();

        require_once dirname(__DIR__) . '/config/database.php';

        $database = new Database();
        $pdo = $database->connect();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection failed.');
        }

        $stmt = $pdo->prepare(
            "SELECT
                n.id,
                n.title,
                n.content,
                n.category_id,
                c.category_name,
                n.created_at,
                n.updated_at
             FROM notes n
             LEFT JOIN categories c
                ON c.id = n.category_id
                AND c.user_id = n.user_id
             WHERE n.id = ?
             AND n.user_id = ?
             LIMIT 1"
        );

        $stmt->execute([$noteId, $userId]);

        $note = $stmt->fetch();

        if (!$note) {
            return 'Note not found.';
        }

        return $this->formatResponse($note);
    }

    #[McpTool(
        name: 'get_categories',
        description: 'Get all categories belonging to the authenticated user.'
    )]
    public function getCategories(): string
    {
        $userId = $this->getAuthenticatedUserId();

        require_once dirname(__DIR__) . '/config/database.php';

        $database = new Database();
        $pdo = $database->connect();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection failed.');
        }

        $stmt = $pdo->prepare(
            "SELECT id, category_name, created_at
             FROM categories
             WHERE user_id = ?
             ORDER BY category_name ASC"
        );

        $stmt->execute([$userId]);

        return $this->formatResponse($stmt->fetchAll());
    }
}

$server = Server::builder()
    ->setServerInfo('Personal Notes MCP Server', '1.0.0')
    ->setDiscovery(__DIR__, ['.'], [], null, ['server.php'])
    ->build();

exit($server->run(new StdioTransport()));
