<?php

namespace Core;

/**
 * Class Request
 * Purpose: Represents an incoming HTTP request.
 * Problem it solves: Encapsulates all aspects of an HTTP request (method, URI, headers, body, query parameters, etc.) into a single, immutable object, providing a clean and consistent interface for accessing request data.
 * Internal working explanation: Parses global PHP superglobals (like $_SERVER, $_GET, $_POST, $_FILES) upon instantiation to populate its properties. Provides methods for safe access to request data.
 */
class Request
{
    /**
     * The HTTP method of the request.
     * @var string
     */
    protected string $method;

    /**
     * The URI of the request.
     * @var string
     */
    protected string $uri;

    /**
     * The request headers.
     * @var array<string, string|array<string>>
     */
    protected array $headers;

    /**
     * The query parameters.
     * @var array<string, mixed>
     */
    protected array $query;

    /**
     * The request body parameters (POST).
     * @var array<string, mixed>
     */
    protected array $request;

    /**
     * The server parameters.
     * @var array<string, mixed>
     */
    protected array $server;

    /**
     * Request constructor.
     * Purpose: Initializes a new Request object by parsing global PHP superglobals.
     * Problem it solves: Provides a convenient way to create a Request object from the current server environment.
     * Internal working explanation: Uses $_SERVER, $_GET, $_POST to populate request properties. Headers are extracted from $_SERVER.
     * @param array<string, mixed> $query The GET parameters (typically $_GET).
     * @param array<string, mixed> $request The POST parameters (typically $_POST).
     * @param array<string, mixed> $server The server parameters (typically $_SERVER).
     */
    public function __construct(array $query = [], array $request = [], array $server = [])
    {
        $this->query = $query ?: $_GET;
        $this->request = $request ?: $_POST;
        $this->server = $server ?: $_SERVER;
        $this->method = $this->server["REQUEST_METHOD"] ?? "GET";
        $this->uri = $this->server["REQUEST_URI"] ?? "/";
        $this->headers = $this->parseHeaders();
    }

    /**
     * Creates a new Request instance from global variables.
     * Purpose: Static factory method to create a Request object from the current global state.
     * Problem it solves: Offers a clean way to instantiate the Request without directly accessing superglobals outside the class.
     * Internal working explanation: Calls the constructor with the global $_GET, $_POST, and $_SERVER arrays.
     * @return static
     */
    public static function createFromGlobals(): static
    {
        return new static($_GET, $_POST, $_SERVER);
    }

    /**
     * Parses HTTP headers from the $_SERVER superglobal.
     * Purpose: Extracts all HTTP headers from the raw server data.
     * Problem it solves: Provides a structured way to access request headers, which are often inconsistently named in $_SERVER.
     * Internal working explanation: Iterates through $_SERVER, identifies headers (prefixed with 'HTTP_'), and normalizes their names.
     * @return array<string, string|array<string>>
     */
    protected function parseHeaders(): array
    {
        $headers = [];
        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$headerName] = $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'])) {
                $headers[str_replace('_', '-', ucwords(strtolower($key), '-'))] = $value;
            }
        }
        return $headers;
    }

    /**
     * Get a specific header from the request.
     * Purpose: Retrieves the value of a specific HTTP header.
     * Problem it solves: Provides a case-insensitive way to get header values, with an optional default.
     * Internal working explanation: Looks up the header in the parsed headers array.
     * @param string $key The header name.
     * @param mixed $default The default value if the header is not found.
     * @return mixed
     */
    public function header(string $key, mixed $default = null): mixed
    {
        $key = str_replace(' ', '-', ucwords(strtolower(str_replace('-', ' ', $key))));
        return $this->headers[$key] ?? $default;
    }

    /**
     * Get all headers.
     * Purpose: Returns all HTTP headers of the request.
     * Problem it solves: Allows full access to the request headers for various processing needs.
     * Internal working explanation: Returns the internal headers array.
     * @return array<string, string|array<string>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * Get the request method.
     * Purpose: Returns the HTTP method (e.g., GET, POST, PUT).
     * Problem it solves: Provides easy access to the request method for routing and conditional logic.
     * Internal working explanation: Returns the stored method property.
     * @return string
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Get the request URI.
     * Purpose: Returns the URI of the request.
     * Problem it solves: Provides easy access to the request URI for routing and logging.
     * Internal working explanation: Returns the stored URI property.
     * @return string
     */
    public function uri(): string
    {
        return $this->uri;
    }

    /**
     * Get a query parameter.
     * Purpose: Retrieves a specific query parameter from the URL.
     * Problem it solves: Provides safe access to GET parameters with an optional default value.
     * Internal working explanation: Looks up the parameter in the internal query array.
     * @param string $key The query parameter name.
     * @param mixed $default The default value if the parameter is not found.
     * @return mixed
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Get all query parameters.
     * Purpose: Returns all query parameters.
     * Problem it solves: Allows full access to GET parameters.
     * Internal working explanation: Returns the internal query array.
     * @return array<string, mixed>
     */
    public function allQuery(): array
    {
        return $this->query;
    }

    /**
     * Get a request body parameter.
     * Purpose: Retrieves a specific parameter from the request body (POST, PUT, PATCH).
     * Problem it solves: Provides safe access to POST/body parameters with an optional default value.
     * Internal working explanation: Looks up the parameter in the internal request array. For JSON bodies, it parses the input stream.
     * @param string $key The request parameter name.
     * @param mixed $default The default value if the parameter is not found.
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        if (empty($this->request) && str_contains($this->header('Content-Type', ''), 'application/json')) {
            $this->request = json_decode(file_get_contents('php://input'), true) ?? [];
        }
        return $this->request[$key] ?? $default;
    }

    /**
     * Get all request body parameters.
     * Purpose: Returns all request body parameters.
     * Problem it solves: Allows full access to POST/body parameters.
     * Internal working explanation: Returns the internal request array, parsing JSON if necessary.
     * @return array<string, mixed>
     */
    public function allInput(): array
    {
        if (empty($this->request) && str_contains($this->header('Content-Type', ''), 'application/json')) {
            $this->request = json_decode(file_get_contents('php://input'), true) ?? [];
        }
        return $this->request;
    }

    /**
     * Get a server parameter.
     * Purpose: Retrieves a specific server parameter.
     * Problem it solves: Provides safe access to $_SERVER variables with an optional default value.
     * Internal working explanation: Looks up the parameter in the internal server array.
     * @param string $key The server parameter name.
     * @param mixed $default The default value if the parameter is not found.
     * @return mixed
     */
    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    /**
     * Checks if the request is an AJAX request.
     * Purpose: Determines if the request was made via AJAX.
     * Problem it solves: Useful for conditional logic in controllers or middleware, e.g., returning JSON for AJAX requests.
     * Internal working explanation: Checks for the 'X-Requested-With' header with a value of 'XMLHttpRequest'.
     * @return bool
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Merges new input into the request.
     * Purpose: Allows adding or overriding request parameters programmatically.
     * Problem it solves: Useful for middleware or internal processes that need to modify request data before it reaches the controller.
     * Internal working explanation: Merges the provided array with the existing request parameters.
     * @param array<string, mixed> $input The input to merge.
     * @return void
     */
    public function merge(array $input): void
    {
        $this->request = array_merge($this->request, $input);
    }
}
