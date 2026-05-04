<?php

namespace Core;

use Core\Container;
use Core\Request;
use Core\Response;

/**
 * Class Kernel
 * Purpose: The Kernel class serves as the central orchestrator for the application.
 * Problem it solves: It provides a single entry point for all requests, ensuring core services are initialized and available throughout the application lifecycle.
 * Internal working explanation: It handles application bootstrapping, manages the service container for dependency injection, and orchestrates the request-response cycle.
 */
class Kernel
{
    /**
     * The application's service container instance.
     * @var Container
     */
    protected Container $container;

    /**
     * Kernel constructor.
     * Purpose: Initializes the Kernel with a service container.
     * Problem it solves: Ensures that the core application services can be managed and resolved from the start.
     * Internal working explanation: Takes a Container instance as a dependency, promoting testability and flexibility.
     * @param Container $container The service container instance.
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Bootstrap the application.
     * Purpose: Initializes core application components and services.
     * Problem it solves: Sets up the necessary environment before handling any requests.
     * Internal working explanation: This method will be responsible for loading configuration, registering service providers, and preparing the application state.
     * @return void
     */
    public function bootstrap(): void
    {
        // Register core services with the container
        $this->container->singleton(Kernel::class, $this);
        $this->container->singleton(Container::class, $this->container);
        $this->container->singleton(Request::class, function () {
            return Request::createFromGlobals();
        });
        // Response will be instantiated per request, not a singleton

        // Setup basic error handling
        $this->setupErrorHandling();

        // TODO: Implement configuration loading, service provider registration, etc.
    }

    /**
     * Handle an incoming HTTP request.
     * Purpose: Processes the incoming request and generates a response.
     * Problem it solves: Acts as the main entry point for request processing, delegating to other components like the Router and Middleware.
     * Internal working explanation: This method will typically involve resolving the route, executing middleware, and dispatching to a controller action.
     * @param Request $request The incoming HTTP request.
     * @return Response The generated HTTP response.
     */
    public function handle(Request $request): Response
    {
        try {
            // For now, a very basic response. Routing and Middleware will be integrated later.
            return new Response('Hello from Kernel! Request URI: ' . htmlspecialchars($request->uri(), ENT_QUOTES, 'UTF-8'), 200);
        } catch (\Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Setup basic error and exception handling.
     * Purpose: Configures PHP to convert errors into exceptions for uniform handling.
     * Problem it solves: Ensures that all errors, including warnings and notices, are caught and handled gracefully.
     * Internal working explanation: Sets custom error and exception handlers.
     */
    protected function setupErrorHandling(): void
    {
        error_reporting(E_ALL);
        
        set_error_handler(function ($level, $message, $file = '', $line = 0) {
            if (error_reporting() & $level) {
                throw new \ErrorException($message, 0, $level, $file, $line);
            }
        });

        set_exception_handler(function (\Throwable $e) {
            $response = $this->handleException($e);
            $response->send();
            exit(1);
        });
    }

    /**
     * Handle an exception and convert it to a Response.
     * Purpose: Provides a centralized way to handle exceptions and generate an appropriate HTTP response.
     * Problem it solves: Prevents raw stack traces from being exposed to users in production and ensures a consistent error response format.
     * Internal working explanation: Creates a Response object with a 500 status code and a generic error message (or detailed message in debug mode).
     * @param \Throwable $e The exception to handle.
     * @return Response The error response.
     */
    protected function handleException(\Throwable $e): Response
    {
        // In a real application, you would check a configuration value (e.g., APP_DEBUG)
        // to determine whether to show detailed error information or a generic message.
        // For this framework, we'll keep it simple for now.
        
        $statusCode = 500;
        $message = 'Internal Server Error';

        // Example: If it's a specific HTTP exception, we could extract the status code
        // if ($e instanceof HttpException) {
        //     $statusCode = $e->getStatusCode();
        //     $message = $e->getMessage();
        // }

        // Basic logging could be added here
        error_log((string) $e);

        return new Response("<h1>{$statusCode} - {$message}</h1><p>An unexpected error occurred.</p>", $statusCode);
    }

    /**
     * Get the application's service container.
     * Purpose: Provides access to the application's service container.
     * Problem it solves: Allows other parts of the application to resolve dependencies.
     * Internal working explanation: Returns the internally held Container instance.
     * @return Container The service container instance.
     */
    public function getContainer(): Container
    {
        return $this->container;
    }
}
