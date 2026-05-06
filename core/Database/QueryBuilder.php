<?php

namespace Core\Database;

use PDO;

/**
 * Class QueryBuilder
 * Purpose: Provides a fluent interface for constructing and executing SQL queries safely.
 * Problem it solves: Abstracts raw SQL, prevents SQL injection via parameter binding,
 * and provides a readable, chainable API for database operations.
 * Internal working explanation: Maintains arrays for query parts (select, where, join, order, etc.),
 * compiles them into parameterized SQL, and executes via Connection.
 */
class QueryBuilder
{
    protected Connection $connection;
    protected string $table;
    protected array $selects = [];
    protected array $wheres = [];
    protected array $joins = [];
    protected array $orders = [];
    protected array $groups = [];
    protected ?int $limit = null;
    protected ?int $offset = null;
    protected array $bindings = [];

    public function __construct(Connection $connection, string $table)
    {
        $this->connection = $connection;
        $this->table = $table;
    }

    /**
     * Static factory for creating a new QueryBuilder instance.
     */
    public static function table(Connection $connection, string $table): static
    {
        return new static($connection, $table);
    }

    /**
     * Set columns to select.
     */
    public function select(string ...$columns): static
    {
        $this->selects = $columns;
        return $this;
    }

    /**
     * Add a WHERE clause.
     */
    public function where(string $column, string $operator, mixed $value, string $boolean = 'AND'): static
    {
        $this->wheres[] = compact('column', 'operator', 'value', 'boolean');
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * Add an OR WHERE clause.
     */
    public function orWhere(string $column, string $operator, mixed $value): static
    {
        return $this->where($column, $operator, $value, 'OR');
    }

    /**
     * Add a WHERE IN clause.
     */
    public function whereIn(string $column, array $values, string $boolean = 'AND'): static
    {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = [
            'column' => $column,
            'operator' => 'IN',
            'value' => "({$placeholders})",
            'boolean' => $boolean,
            'raw' => true,
        ];
        $this->bindings = array_merge($this->bindings, $values);
        return $this;
    }

    /**
     * Add a JOIN clause.
     */
    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): static
    {
        $this->joins[] = "{$type} JOIN `{$table}` ON `{$first}` {$operator} `{$second}`";
        return $this;
    }

    /**
     * Add a LEFT JOIN clause.
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    /**
     * Add ORDER BY clause.
     */
    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = "`{$column}` {$direction}";
        return $this;
    }

    /**
     * Add GROUP BY clause.
     */
    public function groupBy(string ...$columns): static
    {
        $this->groups = $columns;
        return $this;
    }

    /**
     * Set LIMIT.
     */
    public function limit(int $limit): static
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Set OFFSET.
     */
    public function offset(int $offset): static
    {
        $this->offset = $offset;
        return $this;
    }

    /**
     * Execute SELECT and return all results.
     */
    public function get(): array
    {
        $sql = $this->compileSelect();
        return $this->connection->query($sql, $this->bindings)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Execute SELECT and return first result.
     */
    public function first(): ?array
    {
        $this->limit = 1;
        $sql = $this->compileSelect();
        $result = $this->connection->query($sql, $this->bindings)->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Get count of matching rows.
     */
    public function count(): int
    {
        $this->selects = ['COUNT(*) as aggregate'];
        $sql = $this->compileSelect();
        $result = $this->connection->query($sql, $this->bindings)->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['aggregate'] ?? 0);
    }

    /**
     * Insert a new record.
     */
    public function insert(array $data): int
    {
        $columns = implode(', ', array_map(fn($col) => "`{$col}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO `{$this->table}` ({$columns}) VALUES ({$placeholders})";
        $this->connection->query($sql, array_values($data));
        return (int) $this->connection->lastInsertId();
    }

    /**
     * Insert multiple records at once.
     */
    public function insertBatch(array $records): bool
    {
        if (empty($records)) return false;

        $columns = array_keys($records[0]);
        $columnList = implode(', ', array_map(fn($col) => "`{$col}`", $columns));
        $rowPlaceholder = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $allPlaceholders = implode(', ', array_fill(0, count($records), $rowPlaceholder));

        $sql = "INSERT INTO `{$this->table}` ({$columnList}) VALUES {$allPlaceholders}";

        $bindings = [];
        foreach ($records as $record) {
            foreach ($columns as $col) {
                $bindings[] = $record[$col] ?? null;
            }
        }

        $this->connection->query($sql, $bindings);
        return true;
    }

    /**
     * Update records matching WHERE clauses.
     */
    public function update(array $data): int
    {
        $setClause = implode(', ', array_map(fn($col) => "`{$col}` = ?", array_keys($data)));
        $whereClause = $this->compileWheres();
        $sql = "UPDATE `{$this->table}` SET {$setClause} {$whereClause}";
        $params = array_merge(array_values($data), $this->bindings);
        return $this->connection->query($sql, $params)->rowCount();
    }

    /**
     * Delete records matching WHERE clauses.
     */
    public function delete(): int
    {
        $whereClause = $this->compileWheres();
        $sql = "DELETE FROM `{$this->table}` {$whereClause}";
        return $this->connection->query($sql, $this->bindings)->rowCount();
    }

    /**
     * Compile the full SELECT query.
     */
    protected function compileSelect(): string
    {
        $select = empty($this->selects) ? '*' : implode(', ', $this->selects);
        $parts = ["SELECT {$select} FROM `{$this->table}`"];

        if (!empty($this->joins)) {
            $parts[] = implode(' ', $this->joins);
        }
        $parts[] = $this->compileWheres();
        if (!empty($this->groups)) {
            $parts[] = 'GROUP BY ' . implode(', ', array_map(fn($g) => "`{$g}`", $this->groups));
        }
        if (!empty($this->orders)) {
            $parts[] = 'ORDER BY ' . implode(', ', $this->orders);
        }
        if ($this->limit !== null) {
            $parts[] = "LIMIT {$this->limit}";
        }
        if ($this->offset !== null) {
            $parts[] = "OFFSET {$this->offset}";
        }

        return trim(implode(' ', array_filter($parts)));
    }

    /**
     * Compile WHERE clauses.
     */
    protected function compileWheres(): string
    {
        if (empty($this->wheres)) return '';

        $sql = 'WHERE ';
        foreach ($this->wheres as $i => $where) {
            if ($i > 0) {
                $sql .= " {$where['boolean']} ";
            }
            if (!empty($where['raw'])) {
                $sql .= "`{$where['column']}` {$where['operator']} {$where['value']}";
            } else {
                $sql .= "`{$where['column']}` {$where['operator']} ?";
            }
        }
        return $sql;
    }

    /**
     * Reset the builder state for reuse.
     */
    public function reset(): static
    {
        $this->selects = [];
        $this->wheres = [];
        $this->joins = [];
        $this->orders = [];
        $this->groups = [];
        $this->limit = null;
        $this->offset = null;
        $this->bindings = [];
        return $this;
    }
}
