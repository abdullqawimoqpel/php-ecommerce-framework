<?php

namespace Layers\Controllers;

use Core\Request;
use Core\Response;
use Layers\Services\CartService;

/**
 * Class CartController
 * Purpose: Handles HTTP requests related to shopping cart operations.
 * Problem it solves: Provides API endpoints for adding, removing, and viewing cart items.
 * Internal working explanation: Validates input, delegates to CartService for business logic,
 * and returns JSON responses with cart state.
 */
class CartController extends BaseController
{
    protected CartService $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    /**
     * View the current user's cart.
     */
    public function index(Request $request): Response
    {
        $userId = $this->auth->id();
        $cart = $this->cartService->getCart($userId);

        return $this->jsonSuccess($cart);
    }

    /**
     * Add an item to the cart.
     */
    public function addItem(Request $request): Response
    {
        $errors = $this->validate($request, [
            'product_id' => 'required|integer',
            'quantity' => 'required|integer',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $userId = $this->auth->id();
        $productId = (int) $request->input('product_id');
        $quantity = (int) $request->input('quantity');

        try {
            $cart = $this->cartService->addItem($userId, $productId, $quantity);
            return $this->jsonSuccess($cart, 'Item added to cart.');
        } catch (\RuntimeException $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    /**
     * Update item quantity in cart.
     */
    public function updateItem(Request $request): Response
    {
        $errors = $this->validate($request, [
            'product_id' => 'required|integer',
            'quantity' => 'required|integer',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $userId = $this->auth->id();
        $productId = (int) $request->input('product_id');
        $quantity = (int) $request->input('quantity');

        $cart = $this->cartService->updateItemQuantity($userId, $productId, $quantity);

        return $this->jsonSuccess($cart, 'Cart updated.');
    }

    /**
     * Remove an item from the cart.
     */
    public function removeItem(Request $request): Response
    {
        $userId = $this->auth->id();
        $productId = (int) $request->input('product_id');

        $cart = $this->cartService->removeItem($userId, $productId);

        return $this->jsonSuccess($cart, 'Item removed from cart.');
    }

    /**
     * Clear the entire cart.
     */
    public function clear(Request $request): Response
    {
        $userId = $this->auth->id();
        $this->cartService->clearCart($userId);

        return $this->jsonSuccess(null, 'Cart cleared.');
    }
}
