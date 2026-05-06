<?php

namespace Core\Database;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Class Connection
 * Purpose: Manages a single PDO database connection with secure configuration.
 * Problem it solves: Provides a secure, reusable database connection layer using PDO
 * with prepared statements to prevent SQL injection.
 * Internal working explanation: Encapsulates PDO instance creation, query execution
 * with parameter binding, and transaction management.
 */
class Connection
{
    protected PDO $pdo;
    protected static ?Connection $instance = null;

    /**
     * Connection constructor.
     * Purpose: Establishes a secure PDO database connection.
     * Problem it solves: Centralizes connection logic with proper error handling and security settings.
     * Internal working explanation: Creates PDO with strict error mode, disables emulated prepares
     * for true prepared statement security, and sets UTF-8 charset.
     */
    public function __construct(array $config)
    {
        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $config['driver'] ?? 'mysql',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '3306',
            $config['database'] ?? '',
            $config['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => $config['persistent'] ?? false,
        ];

        try {
            $this->pdo = new PDO(
                $dsn,
                $config['username'] ?? 'root',
                $config['password'] ?? '',
                $options
            );
        } catch (PDOException $e) {
            throw new PDOException(
                "Database connection failed: " . $e->getMessage(),
                (int) $e->getCode()
            );
        }
    }

    /**
     * Get singleton instance.
     * Purpose: Provides a single shared connection instance.
     * Problem it solves: Prevents multiple unnecessary database connections.
     * Internal working explanation: Stores and returns a single Connection instance.
     */
    public static function getInstance(array $config = []): static
    {
        if (static::$instance === null) {
            static::$instance = new static($config);
        }
        return static::$instance;
    }

    /**
     * Execute a prepared query with parameter binding.
     * Purpose: Safely executes SQL queries with bound parameters.
     * Problem it solves: Prevents SQL injection by using prepared statements exclusively.
     * Internal working explanation: Prepares the SQL statement, binds parameters, executes, and returns the statement.
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query failed: {$e->getMessage()} | SQL: {$sql}");
            throw $e;
        }
    }

    /**
     * Begin a database transaction.
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit the current transaction.
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * Rollback the current transaction.
     */
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * Get the last inserted ID.
     */
    public function lastInsertId(?string $name = null): string|false
    {
        return $this->pdo->lastInsertId($name);
    }

    /**
     * Get the underlying PDO instance.
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }
}
