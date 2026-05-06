<?php

namespace Core\Cache;

/**
 * Class Cache
 * Purpose: Provides a unified caching layer with file-based and in-memory drivers.
 * Problem it solves: Reduces database load and improves response times by storing
 * frequently accessed data in fast-access storage.
 * Internal working explanation: Uses an in-memory array for request-lifetime caching
 * and file system for persistent caching across requests. Supports TTL expiration.
 */
class Cache
{
    protected string $driver;
    protected string $storagePath;
    protected array $memoryStore = [];
    protected int $defaultTtl = 3600;

    /**
     * Cache constructor.
     * Purpose: Initializes the cache with the specified driver and configuration.
     * Problem it solves: Allows flexible cache configuration for different environments.
     * Internal working explanation: Sets up storage path for file driver, creates directory if needed.
     */
    public function __construct(string $driver = 'file', array $config = [])
    {
        $this->driver = $driver;
        $this->storagePath = $config['path'] ?? '/tmp/cache';
        $this->defaultTtl = $config['ttl'] ?? 3600;

        if ($this->driver === 'file' && !is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }
    }

    /**
     * Get a value from the cache.
     * Purpose: Retrieves a cached value by key.
     * Problem it solves: Provides fast data access without hitting the database.
     * Internal working explanation: Checks memory first, then file storage. Returns null if expired or not found.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        // Check in-memory first
        if (isset($this->memoryStore[$key])) {
            $item = $this->memoryStore[$key];
            if ($item['expires_at'] === 0 || $item['expires_at'] > time()) {
                return $item['value'];
            }
            unset($this->memoryStore[$key]);
        }

        if ($this->driver === 'file') {
            return $this->getFromFile($key) ?? $default;
        }

        return $default;
    }

    /**
     * Store a value in the cache.
     * Purpose: Saves data to cache with optional TTL.
     * Problem it solves: Persists computed or fetched data for future fast retrieval.
     * Internal working explanation: Stores in memory and optionally to file with expiration timestamp.
     */
    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        $ttl = $ttl ?? $this->defaultTtl;
        $expiresAt = $ttl > 0 ? time() + $ttl : 0;

        // Always store in memory for current request
        $this->memoryStore[$key] = [
            'value' => $value,
            'expires_at' => $expiresAt,
        ];

        if ($this->driver === 'file') {
            return $this->saveToFile($key, $value, $expiresAt);
        }

        return true;
    }

    /**
     * Delete a value from the cache.
     */
    public function delete(string $key): bool
    {
        unset($this->memoryStore[$key]);

        if ($this->driver === 'file') {
            $file = $this->getFilePath($key);
            if (file_exists($file)) {
                return unlink($file);
            }
        }

        return true;
    }

    /**
     * Check if a key exists in the cache.
     */
    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    /**
     * Clear all cached data.
     */
    public function flush(): bool
    {
        $this->memoryStore = [];

        if ($this->driver === 'file') {
            $files = glob($this->storagePath . '/*.cache');
            foreach ($files as $file) {
                unlink($file);
            }
        }

        return true;
    }

    /**
     * Get or set a cache value (cache-aside pattern).
     * Purpose: Retrieves from cache or executes callback and caches the result.
     * Problem it solves: Simplifies the common pattern of check-cache-or-compute.
     */
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $value = $this->get($key);

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        $this->set($key, $value, $ttl);

        return $value;
    }

    /**
     * Increment a cached integer value.
     */
    public function increment(string $key, int $step = 1): int
    {
        $value = (int) ($this->get($key) ?? 0);
        $value += $step;
        $this->set($key, $value);
        return $value;
    }

    /**
     * Decrement a cached integer value.
     */
    public function decrement(string $key, int $step = 1): int
    {
        return $this->increment($key, -$step);
    }

    // ==================== File Driver Methods ====================

    protected function getFromFile(string $key): mixed
    {
        $file = $this->getFilePath($key);

        if (!file_exists($file)) return null;

        $content = file_get_contents($file);
        if ($content === false) return null;

        $data = unserialize($content);

        if ($data['expires_at'] !== 0 && $data['expires_at'] < time()) {
            unlink($file);
            return null;
        }

        // Store in memory for subsequent access in same request
        $this->memoryStore[$key] = $data;

        return $data['value'];
    }

    protected function saveToFile(string $key, mixed $value, int $expiresAt): bool
    {
        $file = $this->getFilePath($key);
        $data = serialize([
            'value' => $value,
            'expires_at' => $expiresAt,
        ]);

        return file_put_contents($file, $data, LOCK_EX) !== false;
    }

    protected function getFilePath(string $key): string
    {
        $hash = md5($key);
        return $this->storagePath . '/' . $hash . '.cache';
    }
}
