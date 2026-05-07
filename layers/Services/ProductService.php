<?php

namespace Layers\Services;

use Core\Database\Connection;
use Core\Database\QueryBuilder;
use Core\Cache\Cache;

/**
 * Class ProductService
 * Purpose: Encapsulates product business logic separate from HTTP concerns.
 * Problem it solves: Keeps controllers thin by handling product CRUD, search,
 * and caching logic in a dedicated service layer.
 * Internal working explanation: Uses QueryBuilder for database operations and Cache
 * for performance optimization. Provides methods for all product-related operations.
 */
class ProductService
{
    protected Connection $connection;
    protected Cache $cache;

    public function __construct(Connection $connection, Cache $cache)
    {
        $this->connection = $connection;
        $this->cache = $cache;
    }

    /**
     * Get paginated products with optional filtering.
     */
    public function getProducts(int $page = 1, int $perPage = 15, ?string $category = null, ?string $search = null): array
    {
        $query = new QueryBuilder($this->connection, 'products');
        $query->where('is_active', '=', 1);

        if ($category) {
            $query->where('category_id', '=', $category);
        }

        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $offset = ($page - 1) * $perPage;

        // Get total count
        $countQuery = new QueryBuilder($this->connection, 'products');
        $countQuery->where('is_active', '=', 1);
        $total = $countQuery->count();

        $products = $query->orderBy('created_at', 'DESC')
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'data' => $products,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get a single product by ID with caching.
     */
    public function getProduct(int $id): ?array
    {
        return $this->cache->remember("product_{$id}", 300, function () use ($id) {
            return (new QueryBuilder($this->connection, 'products'))
                ->where('id', '=', $id)
                ->first();
        });
    }

    /**
     * Create a new product.
     */
    public function createProduct(array $data): array
    {
        $productData = [
            'name' => htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'description' => htmlspecialchars($data['description'] ?? '', ENT_QUOTES, 'UTF-8'),
            'price' => (float) $data['price'],
            'sale_price' => (float) ($data['sale_price'] ?? 0),
            'stock' => (int) $data['stock'],
            'sku' => $data['sku'] ?? $this->generateSku(),
            'category_id' => (int) ($data['category_id'] ?? 0),
            'image_url' => $data['image_url'] ?? '',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $id = (new QueryBuilder($this->connection, 'products'))->insert($productData);
        $productData['id'] = $id;

        return $productData;
    }

    /**
     * Update an existing product.
     */
    public function updateProduct(int $id, array $data): ?array
    {
        $existing = $this->getProduct($id);
        if (!$existing) return null;

        $updateData = ['updated_at' => date('Y-m-d H:i:s')];

        if (isset($data['name'])) $updateData['name'] = htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8');
        if (isset($data['description'])) $updateData['description'] = htmlspecialchars($data['description'], ENT_QUOTES, 'UTF-8');
        if (isset($data['price'])) $updateData['price'] = (float) $data['price'];
        if (isset($data['stock'])) $updateData['stock'] = (int) $data['stock'];
        if (isset($data['category_id'])) $updateData['category_id'] = (int) $data['category_id'];
        if (isset($data['is_active'])) $updateData['is_active'] = (int) $data['is_active'];

        (new QueryBuilder($this->connection, 'products'))
            ->where('id', '=', $id)
            ->update($updateData);

        // Invalidate cache
        $this->cache->delete("product_{$id}");

        return $this->getProduct($id);
    }

    /**
     * Delete a product (soft delete by deactivating).
     */
    public function deleteProduct(int $id): bool
    {
        $existing = $this->getProduct($id);
        if (!$existing) return false;

        (new QueryBuilder($this->connection, 'products'))
            ->where('id', '=', $id)
            ->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);

        $this->cache->delete("product_{$id}");
        return true;
    }

    /**
     * Generate URL-friendly slug from name.
     */
    protected function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        return $slug . '-' . substr(uniqid(), -5);
    }

    /**
     * Generate a unique SKU.
     */
    protected function generateSku(): string
    {
        return 'SKU-' . strtoupper(substr(uniqid(), -8));
    }
}
