<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class Product
 * Purpose: Represents a product in the ecommerce catalog.
 * Problem it solves: Provides ORM interface for product data with relationships to categories and orders.
 * Internal working explanation: Extends base Model with product-specific fields and
 * relationship methods for categories (manyToMany) and order items.
 */
class Product extends Model
{
    protected static string $table = 'products';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'name', 'slug', 'description', 'price', 'sale_price', 'stock',
        'sku', 'category_id', 'image_url', 'is_active', 'created_at', 'updated_at'
    ];

    /**
     * Get the categories this product belongs to.
     */
    public function categories(): array
    {
        return $this->manyToMany(
            Category::class,
            'product_categories',
            'product_id',
            'category_id'
        );
    }

    /**
     * Get the category this product belongs to (single category).
     */
    public function category(): ?Model
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Check if product is in stock.
     */
    public function inStock(): bool
    {
        return ($this->stock ?? 0) > 0;
    }

    /**
     * Get the effective price (sale price if available).
     */
    public function effectivePrice(): float
    {
        if ($this->sale_price && $this->sale_price > 0) {
            return (float) $this->sale_price;
        }
        return (float) $this->price;
    }

    /**
     * Reduce stock by quantity.
     */
    public function reduceStock(int $quantity): bool
    {
        if ($this->stock < $quantity) {
            return false;
        }
        $this->stock -= $quantity;
        return $this->save();
    }
}
