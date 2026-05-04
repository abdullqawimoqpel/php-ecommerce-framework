<?php

namespace Core;

/**
 * Class Response
 * Purpose: Represents an outgoing HTTP response.
 * Problem it solves: Encapsulates all aspects of an HTTP response (content, status code, headers) into a single, manageable object, providing a clean and consistent way to construct and send responses.
 * Internal working explanation: Stores the response content, HTTP status code, and headers. Provides methods to set these properties and to send the complete response to the client.
 */
class Response
{
    /**
     * The content of the response.
     * @var string
     */
    protected string $content;

    /**
     * The HTTP status code of the response.
     * @var int
     */
    protected int $statusCode;

    /**
     * The HTTP headers of the response.
     * @var array<string, string|array<string>>
     */
    protected array $headers = [];

    /**
     * Response constructor.
     * Purpose: Initializes a new Response object.
     * Problem it solves: Allows for the creation of a response with initial content and status code.
     * Internal working explanation: Sets the content and status code, and defaults the Content-Type header to text/html.
     * @param string $content The response body content.
     * @param int $statusCode The HTTP status code (e.g., 200, 404).
     * @param array<string, string|array<string>> $headers An array of HTTP headers.
     */
    public function __construct(string $content = ""; int $statusCode = 200, array $headers = [])
    {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = array_merge(["Content-Type" => "text/html"], $headers);
    }

    /**
     * Set the response content.
     * Purpose: Sets the body content of the response.
     * Problem it solves: Allows dynamic modification of the response body.
     * Internal working explanation: Updates the internal content property.
     * @param string $content The content to set.
     * @return self
     */
    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    /**
     * Get the response content.
     * Purpose: Retrieves the body content of the response.
     * Problem it solves: Provides access to the response body for further processing or inspection.
     * Internal working explanation: Returns the internal content property.
     * @return string
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Set the HTTP status code.
     * Purpose: Sets the HTTP status code for the response.
     * Problem it solves: Allows control over the response status, indicating success, errors, or redirects.
     * Internal working explanation: Updates the internal statusCode property.
     * @param int $statusCode The status code to set.
     * @return self
     */
    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    /**
     * Get the HTTP status code.
     * Purpose: Retrieves the HTTP status code of the response.
     * Problem it solves: Provides access to the response status for logging or conditional logic.
     * Internal working explanation: Returns the internal statusCode property.
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Set an HTTP header.
     * Purpose: Adds or updates an HTTP header for the response.
     * Problem it solves: Allows custom headers to be sent, which are crucial for caching, content negotiation, security, etc.
     * Internal working explanation: Adds or overwrites an entry in the internal headers array.
     * @param string $key The header name.
     * @param string $value The header value.
     * @return self
     */
    public function setHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    /**
     * Get an HTTP header.
     * Purpose: Retrieves the value of a specific HTTP header.
     * Problem it solves: Provides access to individual header values.
     * Internal working explanation: Returns the value from the internal headers array, or null if not found.
     * @param string $key The header name.
     * @return string|array<string>|null
     */
    public function getHeader(string $key): string|array|null
    {
        return $this->headers[$key] ?? null;
    }

    /**
     * Get all HTTP headers.
     * Purpose: Retrieves all HTTP headers set for the response.
     * Problem it solves: Provides full access to all response headers.
     * Internal working explanation: Returns the internal headers array.
     * @return array<string, string|array<string>>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Sends the HTTP response to the client.
     * Purpose: Dispatches the status code, headers, and content to the browser.
     * Problem it solves: Finalizes the request-response cycle by sending the complete HTTP response.
     * Internal working explanation: Uses PHP's `http_response_code`, `header`, and `echo` functions to send the response.
     * @return void
     */
    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header(sprintf("%s: %s", $name, $value));
        }

        echo $this->content;
    }

    /**
     * Creates a JSON response.
     * Purpose: Helper method to create a response with JSON content and appropriate header.
     * Problem it solves: Simplifies sending JSON data, which is common in API responses.
     * Internal working explanation: Sets the Content-Type header to application/json and encodes the provided data.
     * @param mixed $data The data to be encoded as JSON.
     * @param int $statusCode The HTTP status code.
     * @param array<string, string|array<string>> $headers Additional headers.
     * @return self
     */
    public static function json(mixed $data, int $statusCode = 200, array $headers = []): self
    {
        $response = new self(json_encode($data), $statusCode, $headers);
        $response->setHeader("Content-Type", "application/json");
        return $response;
    }
}
