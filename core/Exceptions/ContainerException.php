<?php

namespace Core\Exceptions;

use Psr\Container\ContainerExceptionInterface;

/**
 * Class ContainerException
 * Purpose: Custom exception for general container errors.
 * Problem it solves: Provides a specific, catchable exception type for various container-related issues, adhering to PSR-11 standards.
 * Internal working explanation: Extends the base Exception class and implements the PSR-11 ContainerExceptionInterface.
 */
class ContainerException extends \Exception implements ContainerExceptionInterface
{
}
