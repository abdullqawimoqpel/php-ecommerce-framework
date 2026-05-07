<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class Order
 * Purpose: Represents a customer order in the ecommerce system.
 * Problem it solves: Provides ORM interface for order data with relationships to user and order items.
 * Internal working explanation: Extends base Model with order-specific fields,
 * status management, and relationship definitions.
 */
class Order extends Model
{
    protected static string $table = 'orders';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'user_id', 'status', 'total_amount', 'shipping_address',
        'payment_method', 'payment_status', 'notes', 'created_at', 'updated_at'
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_SHIPPED = 'shipped';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the user who placed this order.
     */
    public function user(): ?Model
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the items in this order.
     */
    public function items(): array
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * Check if order can be cancelled.
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    /**
     * Check if order is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_DELIVERED;
    }
}
