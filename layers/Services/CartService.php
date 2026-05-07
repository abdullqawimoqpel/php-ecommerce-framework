<?php

namespace Layers\Services;

use Core\Database\Connection;
use Core\Database\QueryBuilder;

/**
 * Class CartService
 * Purpose: Handles shopping cart business logic.
 * Problem it solves: Manages cart operations (add, remove, update, clear) with
 * stock validation and total calculation.
 * Internal working explanation: Interacts with cart_items and products tables to
 * manage user cart state and validate product availability.
 */
class CartService
{
    protected Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Get the user's cart with product details and totals.
     */
    public function getCart(int $userId): array
    {
        $sql = "SELECT ci.*, p.name as product_name, p.price, p.sale_price, p.image_url, p.stock "
             . "FROM `cart_items` ci "
             . "INNER JOIN `products` p ON p.id = ci.product_id "
             . "WHERE ci.user_id = ? AND p.is_active = 1";

        $items = $this->connection->query($sql, [$userId])->fetchAll(\PDO::FETCH_ASSOC);

        $total = 0;
        foreach ($items as &$item) {
            $price = ($item['sale_price'] > 0) ? $item['sale_price'] : $item['price'];
            $item['unit_price'] = (float) $price;
            $item['subtotal'] = (float) $price * (int) $item['quantity'];
            $total += $item['subtotal'];
        }

        return [
            'items' => $items,
            'items_count' => count($items),
            'total' => round($total, 2),
        ];
    }

    /**
     * Add an item to the cart.
     */
    public function addItem(int $userId, int $productId, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new \RuntimeException('Quantity must be greater than 0.');
        }

        // Check product exists and has stock
        $product = (new QueryBuilder($this->connection, 'products'))
            ->where('id', '=', $productId)
            ->where('is_active', '=', 1)
            ->first();

        if (!$product) {
            throw new \RuntimeException('Product not found.');
        }

        if ($product['stock'] < $quantity) {
            throw new \RuntimeException('Insufficient stock.');
        }

        // Check if item already in cart
        $existing = (new QueryBuilder($this->connection, 'cart_items'))
            ->where('user_id', '=', $userId)
            ->where('product_id', '=', $productId)
            ->first();

        if ($existing) {
            $newQuantity = $existing['quantity'] + $quantity;
            if ($product['stock'] < $newQuantity) {
                throw new \RuntimeException('Insufficient stock for requested quantity.');
            }
            (new QueryBuilder($this->connection, 'cart_items'))
                ->where('id', '=', $existing['id'])
                ->update(['quantity' => $newQuantity, 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            (new QueryBuilder($this->connection, 'cart_items'))->insert([
                'user_id' => $userId,
                'product_id' => $productId,
                'quantity' => $quantity,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->getCart($userId);
    }

    /**
     * Update item quantity in cart.
     */
    public function updateItemQuantity(int $userId, int $productId, int $quantity): array
    {
        if ($quantity <= 0) {
            return $this->removeItem($userId, $productId);
        }

        // Validate stock
        $product = (new QueryBuilder($this->connection, 'products'))
            ->where('id', '=', $productId)
            ->first();

        if ($product && $product['stock'] < $quantity) {
            throw new \RuntimeException('Insufficient stock.');
        }

        (new QueryBuilder($this->connection, 'cart_items'))
            ->where('user_id', '=', $userId)
            ->where('product_id', '=', $productId)
            ->update(['quantity' => $quantity, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->getCart($userId);
    }

    /**
     * Remove an item from the cart.
     */
    public function removeItem(int $userId, int $productId): array
    {
        (new QueryBuilder($this->connection, 'cart_items'))
            ->where('user_id', '=', $userId)
            ->where('product_id', '=', $productId)
            ->delete();

        return $this->getCart($userId);
    }

    /**
     * Clear the entire cart for a user.
     */
    public function clearCart(int $userId): void
    {
        (new QueryBuilder($this->connection, 'cart_items'))
            ->where('user_id', '=', $userId)
            ->delete();
    }
}
