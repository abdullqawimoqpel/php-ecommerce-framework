<?php

namespace Layers;

use Core\Request;
use Core\Response;

/**
 * Interface MiddlewareInterface
 * Purpose: Defines the contract for middleware classes.
 * Problem it solves: Provides a standardized way to define middleware that can process requests before they reach the route handler and responses before they are sent to the client.
 * Internal working explanation: Requires a `handle` method that takes a Request and a callable `next` (representing the next middleware or the route handler) and returns a Response.
 */
interface MiddlewareInterface
{
    /**
     * Handle an incoming request.
     * Purpose: Processes the request or response before/after the main application logic.
     * Problem it solves: Allows for cross-cutting concerns like authentication, logging, or data transformation to be applied modularly.
     * Internal working explanation: The implementation should process the request, call the `$next` callable, and then potentially process the response.
     * @param Request $request The incoming HTTP request.
     * @param callable $next The next middleware in the pipeline or the route handler.
     * @return Response The generated HTTP response.
     */
    public function handle(Request $request, callable $next): Response;
}
