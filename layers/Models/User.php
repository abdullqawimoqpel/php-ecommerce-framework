<?php

namespace Layers\Models;

use Core\ORM\Model;

/**
 * Class User
 * Purpose: Represents a user in the ecommerce system.
 * Problem it solves: Provides an ORM interface for user data with relationships to orders and cart.
 * Internal working explanation: Extends the base Model with user-specific fillable fields,
 * hidden attributes (password), and relationship definitions.
 */
class User extends Model
{
    protected static string $table = 'users';
    protected static string $primaryKey = 'id';

    protected static array $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'address', 'created_at', 'updated_at'
    ];

    protected static array $hidden = ['password'];

    /**
     * Get all orders belonging to this user.
     */
    public function orders(): array
    {
        return $this->hasMany(Order::class, 'user_id');
    }

    /**
     * Get the user's cart items.
     */
    public function cartItems(): array
    {
        return $this->hasMany(Cart::class, 'user_id');
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is manager.
     */
    public function isManager(): bool
    {
        return $this->role === 'manager';
    }
}
