<?php

namespace Layers\Middleware;

use Core\Request;
use Core\Response;

/**
 * Class CsrfMiddleware
 * Purpose: Protects against Cross-Site Request Forgery attacks.
 * Problem it solves: Ensures that state-changing requests originate from the application
 * itself and not from malicious third-party sites.
 * Internal working explanation: Generates a unique token per session, validates it on
 * POST/PUT/DELETE requests by comparing the submitted token with the session token.
 */
class CsrfMiddleware implements MiddlewareInterface
{
    /**
     * HTTP methods that require CSRF verification.
     */
    protected array $verifyMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Routes excluded from CSRF verification (e.g., API webhooks).
     */
    protected array $except = [];

    /**
     * Handle the incoming request.
     * Purpose: Validates CSRF token on state-changing requests.
     * Problem it solves: Blocks forged cross-site requests.
     * Internal working explanation: Skips GET/HEAD/OPTIONS requests. For others,
     * compares the request's _token field or X-CSRF-TOKEN header against the session token.
     */
    public function handle(Request $request, callable $next): Response
    {
        if ($this->shouldVerify($request)) {
            $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
            $sessionToken = $_SESSION['csrf_token'] ?? null;

            if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
                return Response::json([
                    'error' => 'CSRF token mismatch',
                    'message' => 'Invalid or missing CSRF token.',
                ], 419);
            }
        }

        // Generate token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $next($request);
    }

    /**
     * Determine if the request should be CSRF verified.
     */
    protected function shouldVerify(Request $request): bool
    {
        if (!in_array($request->method(), $this->verifyMethods)) {
            return false;
        }

        foreach ($this->except as $pattern) {
            if (str_contains($request->uri(), $pattern)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate a new CSRF token.
     */
    public static function generateToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
