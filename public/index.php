<?php

/**
 * Application Entry Point
 * Purpose: Serves as the single entry point for all HTTP requests.
 * Problem it solves: Centralizes request handling through the framework's Kernel.
 * Internal working explanation: Bootstraps the application, creates a Request from globals,
 * passes it through the Kernel, and sends the Response back to the client.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Core\Kernel;
use Core\Container;
use Core\Request;

// Create the service container
$container = new Container();

// Create and bootstrap the Kernel
$kernel = new Kernel($container);
$kernel->bootstrap();

// Create the request from PHP globals
$request = Request::createFromGlobals();

// Handle the request and get the response
$response = $kernel->handle($request);

// Send the response to the client
$response->send();
