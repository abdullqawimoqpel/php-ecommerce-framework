<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class OrderItem
 * Purpose: Represents a single item within an order.
 * Problem it solves: Stores the product snapshot at time of purchase (price, quantity).
 * Internal working explanation: Links orders to products with quantity and price at purchase time.
 */
class OrderItem extends Model
{
    protected static string $table = 'order_items';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'order_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'total_price', 'created_at'
    ];

    /**
     * Get the order this item belongs to.
     */
    public function order(): ?Model
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the product for this item.
     */
    public function product(): ?Model
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
