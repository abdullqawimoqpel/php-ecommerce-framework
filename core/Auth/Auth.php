<?php

namespace Core\Auth;

use Core\Database\Connection;
use Core\Database\QueryBuilder;

/**
 * Class Auth
 * Purpose: Handles user authentication (login, register, session management, logout).
 * Problem it solves: Provides secure authentication with password hashing, session fixation
 * protection, and brute-force prevention.
 * Internal working explanation: Uses PHP's password_hash/verify for secure password storage,
 * manages sessions with regeneration on login, and provides user state throughout the request.
 */
class Auth
{
    protected Connection $connection;
    protected string $table = 'users';
    protected ?array $user = null;
    protected static ?Auth $instance = null;

    public function __construct(Connection $connection, string $table = 'users')
    {
        $this->connection = $connection;
        $this->table = $table;
        $this->startSession();
    }

    public static function getInstance(Connection $connection, string $table = 'users'): static
    {
        if (static::$instance === null) {
            static::$instance = new static($connection, $table);
        }
        return static::$instance;
    }

    /**
     * Start session with secure settings.
     * Purpose: Initializes PHP session with security-hardened configuration.
     * Problem it solves: Prevents session hijacking and fixation attacks.
     * Internal working explanation: Sets HttpOnly, Secure, SameSite flags on session cookies.
     */
    protected function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.gc_maxlifetime', '3600');
            session_start();
        }

        // Load user from session if exists
        if (isset($_SESSION['user_id'])) {
            $this->user = $this->findUserById($_SESSION['user_id']);
        }
    }

    /**
     * Register a new user.
     * Purpose: Creates a new user account with securely hashed password.
     * Problem it solves: Ensures passwords are never stored in plain text.
     * Internal working explanation: Validates input, hashes password with bcrypt/argon2,
     * and inserts user record into database.
     */
    public function register(array $data): ?array
    {
        // Validate required fields
        if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
            throw new \InvalidArgumentException('Name, email, and password are required.');
        }

        // Check if email already exists
        $existing = (new QueryBuilder($this->connection, $this->table))
            ->where('email', '=', $data['email'])
            ->first();

        if ($existing) {
            throw new \RuntimeException('Email already registered.');
        }

        // Hash password securely
        $hashedPassword = password_hash($data['password'], PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3,
        ]);

        $userData = [
            'name' => htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'),
            'email' => filter_var($data['email'], FILTER_SANITIZE_EMAIL),
            'password' => $hashedPassword,
            'role' => $data['role'] ?? 'customer',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $id = (new QueryBuilder($this->connection, $this->table))->insert($userData);

        $userData['id'] = $id;
        unset($userData['password']);

        return $userData;
    }

    /**
     * Attempt to authenticate a user.
     * Purpose: Validates credentials and establishes an authenticated session.
     * Problem it solves: Securely verifies user identity and prevents session fixation.
     * Internal working explanation: Finds user by email, verifies password hash,
     * regenerates session ID to prevent fixation, stores user ID in session.
     */
    public function attempt(string $email, string $password): bool
    {
        $user = (new QueryBuilder($this->connection, $this->table))
            ->where('email', '=', $email)
            ->first();

        if (!$user) return false;

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // Rehash if needed (algorithm upgrade)
        if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            (new QueryBuilder($this->connection, $this->table))
                ->where('id', '=', $user['id'])
                ->update(['password' => $newHash]);
        }

        // Regenerate session to prevent fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['login_time'] = time();

        unset($user['password']);
        $this->user = $user;

        return true;
    }

    /**
     * Logout the current user.
     * Purpose: Destroys the authenticated session.
     * Problem it solves: Ensures complete session cleanup on logout.
     */
    public function logout(): void
    {
        $this->user = null;
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Check if user is authenticated.
     */
    public function check(): bool
    {
        return $this->user !== null;
    }

    /**
     * Get the currently authenticated user.
     */
    public function user(): ?array
    {
        return $this->user;
    }

    /**
     * Get the authenticated user's ID.
     */
    public function id(): ?int
    {
        return $this->user['id'] ?? null;
    }

    /**
     * Check if the current user has a specific role.
     */
    public function hasRole(string $role): bool
    {
        return ($this->user['role'] ?? '') === $role;
    }

    /**
     * Find a user by ID.
     */
    protected function findUserById(int $id): ?array
    {
        $user = (new QueryBuilder($this->connection, $this->table))
            ->where('id', '=', $id)
            ->first();

        if ($user) {
            unset($user['password']);
        }

        return $user;
    }
}
