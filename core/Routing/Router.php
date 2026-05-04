<?php

namespace Core;

use Core\Request;
use Core\Response;
use Core\Container;
use Core\Route;
use Layers\MiddlewareInterface;

/**
 * Class Router
 * Purpose: Manages the registration, matching, and dispatching of HTTP routes.
 * Problem it solves: Maps incoming HTTP requests to specific application logic (controller actions or closures) based on URI and HTTP method, and orchestrates middleware execution.
 * Internal working explanation: Stores a collection of Route objects. When a request comes in, it attempts to find a matching route. If found, it builds and executes a middleware pipeline before invoking the route's handler.
 */
class Router
{
    /**
     * The application's service container instance.
     * @var Container
     */
    protected Container $container;

    /**
     * The collection of registered routes.
     * @var array<Route>
     */
    protected array $routes = [];

    /**
     * The current route group attributes.
     * @var array<string, mixed>
     */
    protected array $groupStack = [];

    /**
     * Router constructor.
     * Purpose: Initializes the Router with a service container.
     * Problem it solves: Allows the router to resolve controller dependencies and middleware from the container.
     * Internal working explanation: Takes a Container instance as a dependency.
     * @param Container $container The service container instance.
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Register a GET route.
     * Purpose: Defines a route that responds only to GET requests.
     * Problem it solves: Provides a convenient method for common GET requests.
     * Internal working explanation: Calls the generic `addRoute` method with 'GET' method.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function get(string $uri, $action): Route
    {
        return $this->addRoute(["GET"], $uri, $action);
    }

    /**
     * Register a POST route.
     * Purpose: Defines a route that responds only to POST requests.
     * Problem it solves: Provides a convenient method for common POST requests.
     * Internal working explanation: Calls the generic `addRoute` method with 'POST' method.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function post(string $uri, $action): Route
    {
        return $this->addRoute(["POST"], $uri, $action);
    }

    /**
     * Register a PUT route.
     * Purpose: Defines a route that responds only to PUT requests.
     * Problem it solves: Provides a convenient method for common PUT requests.
     * Internal working explanation: Calls the generic `addRoute` method with 'PUT' method.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function put(string $uri, $action): Route
    {
        return $this->addRoute(["PUT"], $uri, $action);
    }

    /**
     * Register a DELETE route.
     * Purpose: Defines a route that responds only to DELETE requests.
     * Problem it solves: Provides a convenient method for common DELETE requests.
     * Internal working explanation: Calls the generic `addRoute` method with 'DELETE' method.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function delete(string $uri, $action): Route
    {
        return $this->addRoute(["DELETE"], $uri, $action);
    }

    /**
     * Register a route for multiple HTTP methods.
     * Purpose: Defines a route that responds to an array of HTTP methods.
     * Problem it solves: Allows a single route definition to handle multiple request types.
     * Internal working explanation: Calls the generic `addRoute` method with the specified methods.
     * @param array<string> $methods The HTTP methods.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function match(array $methods, string $uri, $action): Route
    {
        return $this->addRoute($methods, $uri, $action);
    }

    /**
     * Register a route that responds to any HTTP method.
     * Purpose: Defines a route that responds to all common HTTP methods.
     * Problem it solves: Useful for catch-all routes or development purposes.
     * Internal working explanation: Calls the generic `addRoute` method with all common HTTP methods.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    public function any(string $uri, $action): Route
    {
        return $this->addRoute(["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"], $uri, $action);
    }

    /**
     * Create a route group with shared attributes.
     * Purpose: Organizes routes and applies common attributes (e.g., middleware, prefix) to a set of routes.
     * Problem it solves: Reduces redundancy in route definitions and improves readability and maintainability.
     * Internal working explanation: Pushes group attributes onto a stack, executes the callback to define routes, then pops the group off the stack.
     * @param array<string, mixed> $attributes The group attributes (e.g., 'prefix', 'middleware').
     * @param \Closure $callback The callback that defines the routes within the group.
     * @return void
     */
    public function group(array $attributes, \Closure $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * Add a route to the internal route collection.
     * Purpose: Internal method to create and store a new Route object.
     * Problem it solves: Centralizes the logic for creating and registering routes, applying any active group attributes.
     * Internal working explanation: Creates a new Route instance, applies prefix and middleware from the group stack, and stores it.
     * @param array<string> $methods The HTTP methods.
     * @param string $uri The URI pattern.
     * @param \Closure|array|string $action The route handler action.
     * @return Route
     */
    protected function addRoute(array $methods, string $uri, $action): Route
    {
        $uri = $this->applyGroupPrefix($uri);
        $middleware = $this->applyGroupMiddleware();

        $route = new Route($methods, $uri, $action);
        $route->middleware($middleware);

        $this->routes[] = $route;

        return $route;
    }

    /**
     * Apply group prefixes to a URI.
     * Purpose: Prepends any active group prefixes to the given URI.
     * Problem it solves: Ensures that routes defined within a group automatically inherit the group's URI prefix.
     * Internal working explanation: Iterates through the group stack and concatenates 'prefix' attributes.
     * @param string $uri The URI to prefix.
     * @return string The prefixed URI.
     */
    protected function applyGroupPrefix(string $uri): string
    {
        foreach ($this->groupStack as $group) {
            if (isset($group["prefix"])) {
                $uri = trim($group["prefix"], 
'/') . '/' . trim($uri, '/');
            }
        }
        return '/' . trim($uri, '/');
    }

    /**
     * Apply group middleware to a route.
     * Purpose: Collects all middleware from active route groups.
     * Problem it solves: Ensures that routes defined within a group automatically inherit the group's middleware.
     * Internal working explanation: Iterates through the group stack and collects all 'middleware' attributes.
     * @return array<string>
     */
    protected function applyGroupMiddleware(): array
    {
        $middleware = [];
        foreach ($this->groupStack as $group) {
            if (isset($group["middleware"])) {
                $middleware = array_merge($middleware, (array) $group["middleware"]);
            }
        }
        return $middleware;
    }

    /**
     * Dispatch the incoming request to the appropriate route.
     * Purpose: Finds a matching route for the given request and executes its handler, including middleware.
     * Problem it solves: This is the core of the routing process, turning an HTTP request into an application response.
     * Internal working explanation: Iterates through registered routes, attempts to match the URI and method. If a match is found, it resolves and executes middleware, then the route action, and finally returns the response.
     * @param Request $request The incoming HTTP request.
     * @return Response The generated HTTP response.
     * @throws \Exception If no route is found or method is not allowed.
     */
    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            if ($this->matchRoute($route, $request, $params)) {
                if (in_array($request->method(), $route->getMethods())) {
                    return $this->runRoute($route, $request, $params);
                } else {
                    // Method Not Allowed
                    return new Response("Method Not Allowed", 405);
                }
            }
        }

        // No route found
        return new Response("Not Found", 404);
    }

    /**
     * Attempt to match a route's URI pattern against the request URI.
     * Purpose: Determines if a given route's URI pattern matches the incoming request's URI.
     * Problem it solves: Handles dynamic URI segments and extracts their values.
     * Internal working explanation: Converts the route URI pattern into a regular expression, then attempts to match it against the request URI. Populates `$params` with extracted values.
     * @param Route $route The route to match.
     * @param Request $request The incoming request.
     * @param array<string, string>|null &$params Output parameter for extracted URI parameters.
     * @return bool True if the route matches, false otherwise.
     */
    protected function matchRoute(Route $route, Request $request, ?array &$params): bool
    {
        $pattern = $this->convertUriToRegex($route->getUri());

        if (preg_match($pattern, $request->uri(), $matches)) {
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return true;
        }

        return false;
    }

    /**
     * Convert a route URI pattern to a regular expression.
     * Purpose: Transforms a user-friendly URI pattern (e.g., /users/{id}) into a PCRE compatible regular expression.
     * Problem it solves: Enables flexible route matching with dynamic segments.
     * Internal working explanation: Replaces {segment} placeholders with regex capture groups.
     * @param string $uri The route URI pattern.
     * @return string The regular expression pattern.
     */
    protected function convertUriToRegex(string $uri): string
    {
        $uri = preg_replace("/{([a-zA-Z0-9_]+)}", "(?P<$1>[^/]+)", $uri);
        return "/^" . str_replace('/', '\/', $uri) . "$/";
    }

    /**
     * Run the given route, executing its middleware and action.
     * Purpose: Executes the middleware pipeline and the route handler for a matched route.
     * Problem it solves: Orchestrates the final steps of the request-response cycle for a specific route.
     * Internal working explanation: Builds a middleware pipeline and passes the request through it, eventually invoking the route's action.
     * @param Route $route The matched route.
     * @param Request $request The incoming request.
     * @param array<string, string> $params Extracted URI parameters.
     * @return Response The generated HTTP response.
     * @throws \Exception If middleware or controller action cannot be resolved.
     */
    protected function runRoute(Route $route, Request $request, array $params): Response
    {
        // Merge URI parameters into the request input
        $request->merge($params);

        $middleware = $route->getMiddleware();
        $action = $route->getAction();

        // Build the middleware pipeline
        $pipeline = array_reduce(
            array_reverse($middleware),
            $this->carry(),
            $this->prepareDestination($action, $params)
        );

        return $pipeline($request);
    }

    /**
     * Get a closure that represents the middleware stack.
     * Purpose: Creates a callable that can be used in `array_reduce` to build the middleware pipeline.
     * Problem it solves: Facilitates the creation of a nested callable structure for middleware execution.
     * Internal working explanation: Returns a closure that takes the next callable and returns another closure, effectively chaining middleware.
     * @return \Closure
     */
    protected function carry(): \Closure
    {
        return function ($stack, $middleware) {
            return function (Request $request) use ($stack, $middleware) {
                $middlewareInstance = $this->container->get($middleware);
                if (!$middlewareInstance instanceof MiddlewareInterface) {
                    throw new \Exception(sprintf("Middleware [%s] must implement MiddlewareInterface.", $middleware));
                }
                return $middlewareInstance->handle($request, $stack);
            };
        };
    }

    /**
     * Prepare the final destination (route action) for the middleware pipeline.
     * Purpose: Creates a callable that represents the route's final action, ready to be executed after all middleware.
     * Problem it solves: Provides a consistent interface for the end of the middleware pipeline, whether it's a closure or a controller method.
     * Internal working explanation: If the action is a closure, it's returned directly. If it's a controller@method string, the controller is resolved from the container and the method is prepared for invocation.
     * @param \Closure|array|string $action The route handler action.
     * @param array<string, string> $params Extracted URI parameters.
     * @return \Closure
     * @throws \Exception If the controller or method cannot be resolved.
     */
    protected function prepareDestination($action, array $params): \Closure
    {
        return function (Request $request) use ($action, $params) {
            if ($action instanceof \Closure) {
                return $this->container->call($action, $params);
            } elseif (is_string($action) && str_contains($action, '@')) {
                return $this->container->call($action, $params);
            } elseif (is_array($action) && count($action) === 2 && is_string($action[0])) {
                // Assume it's [ControllerClass::class, 'method']
                $controllerInstance = $this->container->get($action[0]);
                return $this->container->call([$controllerInstance, $action[1]], $params);
            } elseif (is_array($action) && count($action) === 2 && is_object($action[0])) {
                // Assume it's [$controllerInstance, 'method']
                return $this->container->call($action, $params);
            }

            throw new \Exception("Invalid route action.");
        };
    }
}
