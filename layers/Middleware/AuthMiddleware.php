<?php

namespace Layers\Middleware;

use Core\Request;
use Core\Response;
use Core\Auth\Auth;

/**
 * Class AuthMiddleware
 * Purpose: Protects routes by ensuring the user is authenticated.
 * Problem it solves: Prevents unauthorized access to protected endpoints.
 * Internal working explanation: Checks if a valid session exists. If not,
 * returns a 401 Unauthorized response before the request reaches the controller.
 */
class AuthMiddleware implements MiddlewareInterface
{
    protected Auth $auth;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle the incoming request.
     * Purpose: Verifies authentication before allowing request to proceed.
     * Problem it solves: Acts as a gate for protected routes.
     * Internal working explanation: Checks Auth::check(), passes through if authenticated,
     * returns 401 JSON response if not.
     */
    public function handle(Request $request, callable $next): Response
    {
        if (!$this->auth->check()) {
            return Response::json([
                'error' => 'Unauthorized',
                'message' => 'Authentication required.',
            ], 401);
        }

        return $next($request);
    }
}
