<?php

namespace Core;

/**
 * Class Route
 * Purpose: Represents a single route definition within the application.
 * Problem it solves: Encapsulates all information related to a specific route, such as its HTTP methods, URI pattern, handler action, and associated middleware.
 * Internal working explanation: Stores route properties and provides methods to access and modify them, such as adding middleware.
 */
class Route
{
    /**
     * The HTTP methods the route responds to.
     * @var array<string>
     */
    protected array $methods;

    /**
     * The URI pattern the route responds to.
     * @var string
     */
    protected string $uri;

    /**
     * The route handler action (Closure or Controller@method string).
     * @var \Closure|array|string
     */
    protected $action;

    /**
     * The middleware assigned to the route.
     * @var array<string>
     */
    protected array $middleware = [];

    /**
     * Route constructor.
     * Purpose: Initializes a new Route instance.
     * Problem it solves: Creates a structured representation of a route definition.
     * Internal working explanation: Sets the HTTP methods, URI, and action for the route.
     * @param array<string>|string $methods The HTTP methods.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     */
    public function __construct(array|string $methods, string $uri, $action)
    {
        $this->methods = (array) $methods;
        $this->uri = $uri;
        $this->action = $action;
    }

    /**
     * Get the HTTP methods the route responds to.
     * Purpose: Retrieves the allowed HTTP methods for this route.
     * Problem it solves: Used during route matching to ensure the request method is supported.
     * Internal working explanation: Returns the internal methods array.
     * @return array<string>
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * Get the URI pattern the route responds to.
     * Purpose: Retrieves the URI pattern for this route.
     * Problem it solves: Used during route matching to compare against the incoming request URI.
     * Internal working explanation: Returns the internal URI string.
     * @return string
     */
    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * Get the route handler action.
     * Purpose: Retrieves the action to be executed when the route matches.
     * Problem it solves: Provides the callable or controller reference to handle the request.
     * Internal working explanation: Returns the internal action property.
     * @return \Closure|array|string
     */
    public function getAction()
    {
        return $this->action;
    }

    /**
     * Assign middleware to the route.
     * Purpose: Adds one or more middleware to the route's execution pipeline.
     * Problem it solves: Allows route-specific pre/post-processing logic.
     * Internal working explanation: Merges the provided middleware into the internal middleware array.
     * @param array<string>|string $middleware The middleware class name(s) or alias(es).
     * @return self
     */
    public function middleware(array|string $middleware): self
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);
        return $this;
    }

    /**
     * Get the middleware assigned to the route.
     * Purpose: Retrieves the list of middleware for this route.
     * Problem it solves: Used by the Router to build the middleware pipeline before executing the action.
     * Internal working explanation: Returns the internal middleware array.
     * @return array<string>
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }
}
