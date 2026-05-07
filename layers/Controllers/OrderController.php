<?php

namespace Layers\Controllers;

use Core\Request;
use Core\Response;
use Layers\Services\OrderService;

/**
 * Class OrderController
 * Purpose: Handles HTTP requests related to order management.
 * Problem it solves: Provides API endpoints for creating, viewing, and managing orders.
 * Internal working explanation: Validates requests, delegates to OrderService,
 * and returns appropriate responses with order data.
 */
class OrderController extends BaseController
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * List orders (admin sees all, customer sees own).
     */
    public function index(Request $request): Response
    {
        $user = $this->auth->user();
        $page = (int) ($request->input('page') ?? 1);
        $perPage = (int) ($request->input('per_page') ?? 15);

        if ($user['role'] === 'admin' || $user['role'] === 'manager') {
            $orders = $this->orderService->getAllOrders($page, $perPage);
        } else {
            $orders = $this->orderService->getUserOrders($user['id'], $page, $perPage);
        }

        return $this->jsonSuccess($orders);
    }

    /**
     * Show a single order.
     */
    public function show(Request $request): Response
    {
        $id = (int) $request->input('id');
        $user = $this->auth->user();

        $order = $this->orderService->getOrder($id);

        if (!$order) {
            return $this->jsonError('Order not found.', 404);
        }

        // Customers can only view their own orders
        if ($user['role'] === 'customer' && $order['user_id'] !== $user['id']) {
            return $this->jsonError('Unauthorized.', 403);
        }

        return $this->jsonSuccess($order);
    }

    /**
     * Create a new order from cart.
     */
    public function store(Request $request): Response
    {
        $this->authorize('orders.create');

        $errors = $this->validate($request, [
            'shipping_address' => 'required|string|max:500',
            'payment_method' => 'required|string',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $userId = $this->auth->id();

        try {
            $order = $this->orderService->createOrder(
                $userId,
                $request->input('shipping_address'),
                $request->input('payment_method')
            );
            return $this->jsonSuccess($order, 'Order placed successfully.', 201);
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * Update order status (admin/manager only).
     */
    public function updateStatus(Request $request): Response
    {
        $this->authorize('orders.process');

        $id = (int) $request->input('id');
        $status = $request->input('status');

        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            return $this->jsonError('Invalid status.', 422);
        }

        $order = $this->orderService->updateStatus($id, $status);

        if (!$order) {
            return $this->jsonError('Order not found.', 404);
        }

        return $this->jsonSuccess($order, 'Order status updated.');
    }

    /**
     * Cancel an order.
     */
    public function cancel(Request $request): Response
    {
        $id = (int) $request->input('id');
        $user = $this->auth->user();

        try {
            $order = $this->orderService->cancelOrder($id, $user);
            return $this->jsonSuccess($order, 'Order cancelled.');
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }
}
