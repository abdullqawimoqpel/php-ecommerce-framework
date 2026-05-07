<?php

/**
 * API Routes Definition
 * Purpose: Defines all HTTP routes for the ecommerce API.
 * Problem it solves: Centralizes route registration for clean, organized endpoint management.
 * Internal working explanation: Uses the Router to map HTTP methods and URIs to controller actions
 * with appropriate middleware for authentication, CSRF, and rate limiting.
 */

use Core\Routing\Router;

/** @var Router $router */

// ============================================================
// Public Routes (No Authentication Required)
// ============================================================

// Auth Routes
$router->post('/api/auth/register', 'Layers\Controllers\AuthController@register');
$router->post('/api/auth/login', 'Layers\Controllers\AuthController@login');

// Public Product Routes
$router->get('/api/products', 'Layers\Controllers\ProductController@index');
$router->get('/api/products/{id}', 'Layers\Controllers\ProductController@show');

// ============================================================
// Protected Routes (Authentication Required)
// ============================================================

// Auth Routes (Protected)
$router->group(['middleware' => ['auth']], function (Router $router) {

    // Profile
    $router->get('/api/auth/profile', 'Layers\Controllers\AuthController@profile');
    $router->post('/api/auth/logout', 'Layers\Controllers\AuthController@logout');

    // Cart Routes
    $router->get('/api/cart', 'Layers\Controllers\CartController@index');
    $router->post('/api/cart/add', 'Layers\Controllers\CartController@addItem');
    $router->put('/api/cart/update', 'Layers\Controllers\CartController@updateItem');
    $router->delete('/api/cart/remove', 'Layers\Controllers\CartController@removeItem');
    $router->delete('/api/cart/clear', 'Layers\Controllers\CartController@clear');

    // Order Routes
    $router->get('/api/orders', 'Layers\Controllers\OrderController@index');
    $router->get('/api/orders/{id}', 'Layers\Controllers\OrderController@show');
    $router->post('/api/orders', 'Layers\Controllers\OrderController@store');
    $router->post('/api/orders/{id}/cancel', 'Layers\Controllers\OrderController@cancel');
});

// ============================================================
// Admin/Manager Routes
// ============================================================

$router->group(['middleware' => ['auth']], function (Router $router) {

    // Product Management
    $router->post('/api/admin/products', 'Layers\Controllers\ProductController@store');
    $router->put('/api/admin/products/{id}', 'Layers\Controllers\ProductController@update');
    $router->delete('/api/admin/products/{id}', 'Layers\Controllers\ProductController@destroy');

    // Order Management
    $router->put('/api/admin/orders/{id}/status', 'Layers\Controllers\OrderController@updateStatus');
});
