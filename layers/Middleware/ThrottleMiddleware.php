<?php

namespace Layers\Middleware;

use Core\Request;
use Core\Response;
use Core\Cache\Cache;

/**
 * Class ThrottleMiddleware
 * Purpose: Implements rate limiting to prevent abuse and brute-force attacks.
 * Problem it solves: Limits the number of requests a client can make within a time window,
 * protecting against DDoS, brute-force login attempts, and API abuse.
 * Internal working explanation: Uses the cache to track request counts per IP address.
 * If the limit is exceeded, returns a 429 Too Many Requests response.
 */
class ThrottleMiddleware implements MiddlewareInterface
{
    protected Cache $cache;
    protected int $maxAttempts;
    protected int $decayMinutes;

    public function __construct(Cache $cache, int $maxAttempts = 60, int $decayMinutes = 1)
    {
        $this->cache = $cache;
        $this->maxAttempts = $maxAttempts;
        $this->decayMinutes = $decayMinutes;
    }

    /**
     * Handle the incoming request.
     * Purpose: Checks rate limit before allowing request to proceed.
     * Problem it solves: Prevents excessive requests from a single source.
     * Internal working explanation: Creates a cache key from client IP, increments counter,
     * checks against max attempts, returns 429 if exceeded.
     */
    public function handle(Request $request, callable $next): Response
    {
        $key = $this->resolveRequestSignature($request);
        $attempts = (int) ($this->cache->get($key) ?? 0);

        if ($attempts >= $this->maxAttempts) {
            return $this->buildTooManyAttemptsResponse();
        }

        $this->cache->set($key, $attempts + 1, $this->decayMinutes * 60);

        $response = $next($request);

        // Add rate limit headers
        $response->setHeader('X-RateLimit-Limit', (string) $this->maxAttempts);
        $response->setHeader('X-RateLimit-Remaining', (string) max(0, $this->maxAttempts - $attempts - 1));

        return $response;
    }

    /**
     * Generate a unique key for the request based on IP.
     */
    protected function resolveRequestSignature(Request $request): string
    {
        $ip = $request->ip() ?? '0.0.0.0';
        return 'throttle:' . md5($ip . '|' . $request->uri());
    }

    /**
     * Build the 429 Too Many Requests response.
     */
    protected function buildTooManyAttemptsResponse(): Response
    {
        $response = Response::json([
            'error' => 'Too Many Requests',
            'message' => 'Rate limit exceeded. Please try again later.',
        ], 429);

        $response->setHeader('Retry-After', (string) ($this->decayMinutes * 60));
        return $response;
    }
}
