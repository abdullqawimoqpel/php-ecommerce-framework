<?php

namespace Core\Exceptions;

/**
 * Class MethodNotAllowedException
 * Purpose: Custom exception for when a route is found but the HTTP method is not allowed.
 * Problem it solves: Provides a specific, catchable exception type for 405 Method Not Allowed errors, allowing for centralized and consistent error handling.
 * Internal working explanation: Extends the base Exception class.
 */
class MethodNotAllowedException extends \Exception
{
    protected $message = 'Method Not Allowed';
    protected $code = 405;
}
