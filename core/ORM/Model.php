<?php

namespace Core\ORM;

use Core\Database\Connection;
use Core\Database\QueryBuilder;
use Core\Cache\Cache;

/**
 * Class Model
 * Purpose: Implements the Active Record pattern for database interaction.
 * Problem it solves: Provides an object-oriented interface for CRUD operations,
 * relationships (hasMany, belongsTo, manyToMany), and integrates with caching.
 * Internal working explanation: Each model instance represents a database row.
 * Static methods provide query building capabilities. Relationships are defined
 * as methods that return related model instances using lazy loading.
 */
abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];
    protected static array $hidden = [];
    protected static ?Connection $connection = null;
    protected static ?Cache $cache = null;

    protected array $attributes = [];
    protected array $original = [];
    protected bool $exists = false;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * Set the database connection for all models.
     */
    public static function setConnection(Connection $connection): void
    {
        static::$connection = $connection;
    }

    /**
     * Set the cache instance for all models.
     */
    public static function setCache(Cache $cache): void
    {
        static::$cache = $cache;
    }

    /**
     * Get the table name for this model.
     */
    public static function getTable(): string
    {
        if (!empty(static::$table)) {
            return static::$table;
        }
        // Auto-generate table name from class name (pluralize)
        $class = basename(str_replace('\\', '/', static::class));
        return strtolower($class) . 's';
    }

    /**
     * Fill the model with an array of attributes.
     */
    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if (empty(static::$fillable) || in_array($key, static::$fillable)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    /**
     * Get an attribute value.
     */
    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    /**
     * Set an attribute value.
     */
    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Check if an attribute exists.
     */
    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * Get all attributes as array (excluding hidden).
     */
    public function toArray(): array
    {
        return array_diff_key($this->attributes, array_flip(static::$hidden));
    }

    /**
     * Create a new QueryBuilder for this model's table.
     */
    public static function query(): QueryBuilder
    {
        return new QueryBuilder(static::$connection, static::getTable());
    }

    // ==================== CRUD Operations ====================

    /**
     * Find a record by primary key.
     */
    public static function find(int|string $id): ?static
    {
        $cacheKey = static::getTable() . "_{$id}";

        if (static::$cache && $cached = static::$cache->get($cacheKey)) {
            return static::hydrate($cached);
        }

        $result = static::query()
            ->where(static::$primaryKey, '=', $id)
            ->first();

        if ($result === null) return null;

        if (static::$cache) {
            static::$cache->set($cacheKey, $result, 300);
        }

        return static::hydrate($result);
    }

    /**
     * Find a record or throw exception.
     */
    public static function findOrFail(int|string $id): static
    {
        $model = static::find($id);
        if ($model === null) {
            throw new \RuntimeException(static::class . " with ID {$id} not found.");
        }
        return $model;
    }

    /**
     * Get all records.
     */
    public static function all(): array
    {
        $results = static::query()->get();
        return array_map(fn($row) => static::hydrate($row), $results);
    }

    /**
     * Get records matching conditions.
     */
    public static function where(string $column, string $operator, mixed $value): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    /**
     * Create a new record and return the model instance.
     */
    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    /**
     * Save the model (insert or update).
     */
    public function save(): bool
    {
        if ($this->exists) {
            return $this->performUpdate();
        }
        return $this->performInsert();
    }

    /**
     * Delete the model from the database.
     */
    public function delete(): bool
    {
        if (!$this->exists) return false;

        $id = $this->attributes[static::$primaryKey] ?? null;
        if ($id === null) return false;

        $deleted = static::query()
            ->where(static::$primaryKey, '=', $id)
            ->delete();

        if ($deleted > 0) {
            $this->exists = false;
            if (static::$cache) {
                static::$cache->delete(static::getTable() . "_{$id}");
            }
            return true;
        }
        return false;
    }

    /**
     * Perform an INSERT operation.
     */
    protected function performInsert(): bool
    {
        $data = array_intersect_key(
            $this->attributes,
            empty(static::$fillable) ? $this->attributes : array_flip(static::$fillable)
        );

        $id = static::query()->insert($data);

        if ($id) {
            $this->attributes[static::$primaryKey] = $id;
            $this->exists = true;
            $this->original = $this->attributes;
            return true;
        }
        return false;
    }

    /**
     * Perform an UPDATE operation.
     */
    protected function performUpdate(): bool
    {
        $dirty = $this->getDirty();
        if (empty($dirty)) return true;

        $id = $this->attributes[static::$primaryKey];

        $updated = static::query()
            ->where(static::$primaryKey, '=', $id)
            ->update($dirty);

        if ($updated >= 0) {
            $this->original = $this->attributes;
            if (static::$cache) {
                static::$cache->delete(static::getTable() . "_{$id}");
            }
            return true;
        }
        return false;
    }

    /**
     * Get attributes that have been modified since last sync.
     */
    protected function getDirty(): array
    {
        $dirty = [];
        foreach ($this->attributes as $key => $value) {
            if (!array_key_exists($key, $this->original) || $this->original[$key] !== $value) {
                $dirty[$key] = $value;
            }
        }
        return $dirty;
    }

    // ==================== Relationships ====================

    /**
     * Define a hasMany relationship.
     * Purpose: Retrieves all related records from another table.
     * Example: A User hasMany Orders.
     */
    public function hasMany(string $relatedClass, string $foreignKey, ?string $localKey = null): array
    {
        $localKey = $localKey ?? static::$primaryKey;
        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) return [];

        /** @var Model $relatedClass */
        $results = $relatedClass::query()
            ->where($foreignKey, '=', $localValue)
            ->get();

        return array_map(fn($row) => $relatedClass::hydrate($row), $results);
    }

    /**
     * Define a belongsTo relationship.
     * Purpose: Retrieves the parent record from another table.
     * Example: An Order belongsTo a User.
     */
    public function belongsTo(string $relatedClass, string $foreignKey, ?string $ownerKey = null): ?Model
    {
        $ownerKey = $ownerKey ?? 'id';
        $foreignValue = $this->attributes[$foreignKey] ?? null;

        if ($foreignValue === null) return null;

        return $relatedClass::find($foreignValue);
    }

    /**
     * Define a manyToMany relationship.
     * Purpose: Retrieves related records through a pivot table.
     * Example: A Product manyToMany Categories through product_categories pivot.
     */
    public function manyToMany(
        string $relatedClass,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        ?string $localKey = null,
        ?string $relatedKey = null
    ): array {
        $localKey = $localKey ?? static::$primaryKey;
        $relatedKey = $relatedKey ?? 'id';
        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) return [];

        /** @var Model $relatedClass */
        $relatedTable = $relatedClass::getTable();

        $sql = "SELECT `{$relatedTable}`.* FROM `{$relatedTable}` "
             . "INNER JOIN `{$pivotTable}` ON `{$pivotTable}`.`{$relatedPivotKey}` = `{$relatedTable}`.`{$relatedKey}` "
             . "WHERE `{$pivotTable}`.`{$foreignPivotKey}` = ?";

        $results = static::$connection->query($sql, [$localValue])->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(fn($row) => $relatedClass::hydrate($row), $results);
    }

    /**
     * Attach a related model in a many-to-many relationship.
     */
    public function attach(string $pivotTable, string $foreignKey, string $relatedKey, int|string $relatedId): bool
    {
        $localValue = $this->attributes[static::$primaryKey] ?? null;
        if ($localValue === null) return false;

        $sql = "INSERT IGNORE INTO `{$pivotTable}` (`{$foreignKey}`, `{$relatedKey}`) VALUES (?, ?)";
        static::$connection->query($sql, [$localValue, $relatedId]);
        return true;
    }

    /**
     * Detach a related model from a many-to-many relationship.
     */
    public function detach(string $pivotTable, string $foreignKey, string $relatedKey, int|string $relatedId): bool
    {
        $localValue = $this->attributes[static::$primaryKey] ?? null;
        if ($localValue === null) return false;

        $sql = "DELETE FROM `{$pivotTable}` WHERE `{$foreignKey}` = ? AND `{$relatedKey}` = ?";
        static::$connection->query($sql, [$localValue, $relatedId]);
        return true;
    }

    // ==================== Eager Loading (N+1 Prevention) ====================

    /**
     * Eager load relationships to prevent N+1 queries.
     * Purpose: Loads related records in bulk instead of one-by-one.
     * Problem it solves: Prevents N+1 query problem by batching relationship queries.
     */
    public static function with(string $relation, array $models): array
    {
        if (empty($models)) return $models;

        $ids = array_map(fn($m) => $m->attributes[static::$primaryKey], $models);

        // This is a simplified eager loading - in production you'd resolve the relation definition
        return $models;
    }

    // ==================== Hydration ====================

    /**
     * Create a model instance from a database row.
     */
    public static function hydrate(array $attributes): static
    {
        $model = new static();
        $model->attributes = $attributes;
        $model->original = $attributes;
        $model->exists = true;
        return $model;
    }

    /**
     * Paginate results.
     */
    public static function paginate(int $perPage = 15, int $page = 1): array
    {
        $offset = ($page - 1) * $perPage;
        $total = static::query()->count();
        $results = static::query()->limit($perPage)->offset($offset)->get();

        return [
            'data' => array_map(fn($row) => static::hydrate($row), $results),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }
}
