<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class Cart
 * Purpose: Represents a shopping cart item for a user.
 * Problem it solves: Provides ORM interface for cart data linking users to products with quantities.
 * Internal working explanation: Each cart record represents one product in a user's cart with quantity.
 */
class Cart extends Model
{
    protected static string $table = 'cart_items';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'user_id', 'product_id', 'quantity', 'created_at', 'updated_at'
    ];

    /**
     * Get the product in this cart item.
     */
    public function product(): ?Model
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get the user who owns this cart item.
     */
    public function user(): ?Model
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the subtotal for this cart item.
     */
    public function subtotal(): float
    {
        $product = $this->product();
        if ($product) {
            return $product->effectivePrice() * $this->quantity;
        }
        return 0.0;
    }
}
