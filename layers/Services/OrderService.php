<?php

namespace Layers\Services;

use Core\Database\Connection;
use Core\Database\QueryBuilder;
use Core\Events\EventDispatcher;

/**
 * Class OrderService
 * Purpose: Handles order business logic including creation, status management, and cancellation.
 * Problem it solves: Manages the complete order lifecycle with stock management,
 * payment processing preparation, and event dispatching.
 * Internal working explanation: Creates orders from cart items within a transaction,
 * reduces product stock, clears cart, and dispatches events for notifications.
 */
class OrderService
{
    protected Connection $connection;
    protected CartService $cartService;

    public function __construct(Connection $connection, CartService $cartService)
    {
        $this->connection = $connection;
        $this->cartService = $cartService;
    }

    /**
     * Create an order from the user's cart.
     * Uses database transaction to ensure atomicity.
     */
    public function createOrder(int $userId, string $shippingAddress, string $paymentMethod): array
    {
        $cart = $this->cartService->getCart($userId);

        if (empty($cart['items'])) {
            throw new \RuntimeException('Cart is empty.');
        }

        $this->connection->beginTransaction();

        try {
            // Create the order
            $orderId = (new QueryBuilder($this->connection, 'orders'))->insert([
                'user_id' => $userId,
                'status' => 'pending',
                'total_amount' => $cart['total'],
                'shipping_address' => htmlspecialchars($shippingAddress, ENT_QUOTES, 'UTF-8'),
                'payment_method' => htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8'),
                'payment_status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // Create order items and reduce stock
            foreach ($cart['items'] as $item) {
                // Insert order item
                (new QueryBuilder($this->connection, 'order_items'))->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['subtotal'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                // Reduce stock
                $newStock = $item['stock'] - $item['quantity'];
                if ($newStock < 0) {
                    throw new \RuntimeException("Insufficient stock for product: {$item['product_name']}");
                }

                (new QueryBuilder($this->connection, 'products'))
                    ->where('id', '=', $item['product_id'])
                    ->update(['stock' => $newStock]);
            }

            // Clear the cart
            $this->cartService->clearCart($userId);

            $this->connection->commit();

            // Dispatch order created event
            EventDispatcher::getInstance()->dispatch('order.created', [
                'order_id' => $orderId,
                'user_id' => $userId,
                'total' => $cart['total'],
            ]);

            return $this->getOrder($orderId);

        } catch (\Exception $e) {
            $this->connection->rollBack();
            throw new \RuntimeException('Order creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Get a single order with its items.
     */
    public function getOrder(int $orderId): ?array
    {
        $order = (new QueryBuilder($this->connection, 'orders'))
            ->where('id', '=', $orderId)
            ->first();

        if (!$order) return null;

        $order['items'] = (new QueryBuilder($this->connection, 'order_items'))
            ->where('order_id', '=', $orderId)
            ->get();

        return $order;
    }

    /**
     * Get all orders with pagination (admin).
     */
    public function getAllOrders(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $total = (new QueryBuilder($this->connection, 'orders'))->count();

        $orders = (new QueryBuilder($this->connection, 'orders'))
            ->orderBy('created_at', 'DESC')
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'data' => $orders,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get orders for a specific user.
     */
    public function getUserOrders(int $userId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        $total = (new QueryBuilder($this->connection, 'orders'))
            ->where('user_id', '=', $userId)
            ->count();

        $orders = (new QueryBuilder($this->connection, 'orders'))
            ->where('user_id', '=', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit($perPage)
            ->offset($offset)
            ->get();

        return [
            'data' => $orders,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Update order status.
     */
    public function updateStatus(int $orderId, string $status): ?array
    {
        $order = $this->getOrder($orderId);
        if (!$order) return null;

        (new QueryBuilder($this->connection, 'orders'))
            ->where('id', '=', $orderId)
            ->update([
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        EventDispatcher::getInstance()->dispatch('order.status_changed', [
            'order_id' => $orderId,
            'old_status' => $order['status'],
            'new_status' => $status,
        ]);

        return $this->getOrder($orderId);
    }

    /**
     * Cancel an order (restore stock).
     */
    public function cancelOrder(int $orderId, array $user): array
    {
        $order = $this->getOrder($orderId);

        if (!$order) {
            throw new \RuntimeException('Order not found.');
        }

        // Customers can only cancel their own orders
        if ($user['role'] === 'customer' && $order['user_id'] !== $user['id']) {
            throw new \RuntimeException('Unauthorized to cancel this order.');
        }

        if (!in_array($order['status'], ['pending', 'processing'])) {
            throw new \RuntimeException('Order cannot be cancelled in its current status.');
        }

        $this->connection->beginTransaction();

        try {
            // Restore stock
            foreach ($order['items'] as $item) {
                $product = (new QueryBuilder($this->connection, 'products'))
                    ->where('id', '=', $item['product_id'])
                    ->first();

                if ($product) {
                    (new QueryBuilder($this->connection, 'products'))
                        ->where('id', '=', $item['product_id'])
                        ->update(['stock' => $product['stock'] + $item['quantity']]);
                }
            }

            // Update order status
            (new QueryBuilder($this->connection, 'orders'))
                ->where('id', '=', $orderId)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            $this->connection->commit();

            EventDispatcher::getInstance()->dispatch('order.cancelled', [
                'order_id' => $orderId,
                'user_id' => $order['user_id'],
            ]);

            return $this->getOrder($orderId);

        } catch (\Exception $e) {
            $this->connection->rollBack();
            throw new \RuntimeException('Cancellation failed: ' . $e->getMessage());
        }
    }
}
