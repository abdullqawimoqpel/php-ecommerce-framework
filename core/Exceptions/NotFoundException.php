<?php

namespace Core\Exceptions;

use Psr\Container\NotFoundExceptionInterface;

/**
 * Class NotFoundException
 * Purpose: Custom exception for when a service is not found in the container.
 * Problem it solves: Provides a specific, catchable exception type for container resolution failures, adhering to PSR-11 standards.
 * Internal working explanation: Extends the base Exception class and implements the PSR-11 NotFoundExceptionInterface.
 */
class NotFoundException extends \Exception implements NotFoundExceptionInterface
{
}
