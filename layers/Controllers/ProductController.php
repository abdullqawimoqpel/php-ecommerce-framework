<?php

namespace Layers\Controllers;

use Core\Request;
use Core\Response;
use Layers\Services\ProductService;

/**
 * Class ProductController
 * Purpose: Handles HTTP requests related to product management.
 * Problem it solves: Provides CRUD API endpoints for products in the ecommerce system.
 * Internal working explanation: Receives requests, validates input, delegates business
 * logic to ProductService, and returns appropriate JSON responses.
 */
class ProductController extends BaseController
{
    protected ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * List all products with pagination.
     */
    public function index(Request $request): Response
    {
        $page = (int) ($request->input('page') ?? 1);
        $perPage = (int) ($request->input('per_page') ?? 15);
        $category = $request->input('category');
        $search = $request->input('search');

        $products = $this->productService->getProducts($page, $perPage, $category, $search);

        return $this->jsonSuccess($products);
    }

    /**
     * Show a single product.
     */
    public function show(Request $request): Response
    {
        $id = (int) $request->input('id');
        $product = $this->productService->getProduct($id);

        if (!$product) {
            return $this->jsonError('Product not found.', 404);
        }

        return $this->jsonSuccess($product);
    }

    /**
     * Create a new product.
     */
    public function store(Request $request): Response
    {
        $this->authorize('products.create');

        $errors = $this->validate($request, [
            'name' => 'required|string|min:2|max:255',
            'price' => 'required|numeric',
            'description' => 'string|max:5000',
            'stock' => 'required|integer',
            'category_id' => 'integer',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $product = $this->productService->createProduct($request->allInput());

        return $this->jsonSuccess($product, 'Product created successfully.', 201);
    }

    /**
     * Update an existing product.
     */
    public function update(Request $request): Response
    {
        $this->authorize('products.edit');

        $id = (int) $request->input('id');

        $errors = $this->validate($request, [
            'name' => 'string|min:2|max:255',
            'price' => 'numeric',
            'stock' => 'integer',
        ]);

        if (!empty($errors)) {
            return $this->jsonError('Validation failed.', 422, $errors);
        }

        $product = $this->productService->updateProduct($id, $request->allInput());

        if (!$product) {
            return $this->jsonError('Product not found.', 404);
        }

        return $this->jsonSuccess($product, 'Product updated successfully.');
    }

    /**
     * Delete a product.
     */
    public function destroy(Request $request): Response
    {
        $this->authorize('products.delete');

        $id = (int) $request->input('id');
        $deleted = $this->productService->deleteProduct($id);

        if (!$deleted) {
            return $this->jsonError('Product not found.', 404);
        }

        return $this->jsonSuccess(null, 'Product deleted successfully.');
    }
}
