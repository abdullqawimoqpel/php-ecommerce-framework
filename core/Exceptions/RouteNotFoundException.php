<?php

namespace Core\Exceptions;

/**
 * Class RouteNotFoundException
 * Purpose: Custom exception for when no matching route is found for a request.
 * Problem it solves: Provides a specific, catchable exception type for 404 Not Found errors, allowing for centralized and consistent error handling.
 * Internal working explanation: Extends the base Exception class.
 */
class RouteNotFoundException extends \Exception
{
    protected $message = 'Not Found';
    protected $code = 404;
}
