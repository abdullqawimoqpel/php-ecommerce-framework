<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class Category
 * Purpose: Represents a product category in the ecommerce system.
 * Problem it solves: Organizes products into categories for better navigation and filtering.
 * Internal working explanation: Supports hierarchical categories with parent_id and
 * many-to-many relationship with products.
 */
class Category extends Model
{
    protected static string $table = 'categories';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'name', 'slug', 'description', 'parent_id', 'image_url', 'is_active', 'created_at', 'updated_at'
    ];

    /**
     * Get products in this category.
     */
    public function products(): array
    {
        return $this->manyToMany(
            Product::class,
            'product_categories',
            'category_id',
            'product_id'
        );
    }

    /**
     * Get parent category.
     */
    public function parent(): ?Model
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get child categories.
     */
    public function children(): array
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
}
