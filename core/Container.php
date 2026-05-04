<?php

namespace Core;

use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Container\ContainerExceptionInterface;

/**
 * Class Container
 * Purpose: Implements a simple Dependency Injection Container (DIC) for managing and resolving application dependencies.
 * Problem it solves: Decouples components by centralizing dependency management, making code more modular, testable, and maintainable. It eliminates hardcoded dependencies.
 * Internal working explanation: Stores service definitions (closures or instances) and resolves them upon request. It supports both singleton and transient services.
 */
class Container implements ContainerInterface
{
    /**
     * Array to store service definitions (closures or instances).
     * @var array<string, mixed>
     */
    protected array $bindings = [];

    /**
     * Array to store resolved shared (singleton) instances.
     * @var array<string, mixed>
     */
    protected array $instances = [];

    /**
     * Binds an abstract type to a concrete implementation or a factory closure.
     * Purpose: Registers a service or parameter with the container.
     * Problem it solves: Allows the application to define how a dependency should be resolved when requested.
     * Internal working explanation: Stores the given `$concrete` (which can be a class name or a closure) against the `$abstract` key.
     * @param string $abstract The abstract type or identifier.
     * @param mixed $concrete The concrete implementation or a closure that returns an instance.
     * @param bool $shared Whether the binding should be a singleton (shared instance).
     * @return void
     */
    public function bind(string $abstract, mixed $concrete = null, bool $shared = false): void
    {
        if (is_null($concrete)) {
            $concrete = $abstract;
        }
        $this->bindings[$abstract] = compact('concrete', 'shared');
    }

    /**
     * Binds an abstract type to a concrete implementation as a singleton.
     * Purpose: Registers a service as a singleton, meaning only one instance will be created and reused.
     * Problem it solves: Prevents unnecessary object instantiation and ensures consistent state for shared services.
     * Internal working explanation: Calls the `bind` method with the `$shared` parameter set to true.
     * @param string $abstract The abstract type or identifier.
     * @param mixed $concrete The concrete implementation or a closure that returns an instance.
     * @return void
     */
    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * Finds an entry of the container by its identifier and returns it.
     * Purpose: Resolves a service from the container.
     * Problem it solves: Provides an instance of the requested dependency, automatically handling its creation and dependencies.
     * Internal working explanation: Checks if an instance already exists (for singletons), otherwise builds a new one using reflection or the registered binding.
     * @param string $id Identifier of the entry to look for.
     * @throws NotFoundExceptionInterface  No entry was found for **this** identifier.
     * @throws ContainerExceptionInterface Error while retrieving the entry.
     * @return mixed Entry.
     */
    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        $concrete = $this->getConcrete($id);

        $object = $this->build($concrete);

        if (isset($this->bindings[$id]['shared']) && $this->bindings[$id]['shared'] === true) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    /**
     * Returns true if the container can return an entry for the given identifier.
     * Returns false otherwise.
     * Purpose: Checks if a service can be resolved by the container.
     * Problem it solves: Allows for conditional logic based on service availability without attempting to resolve it.
     * Internal working explanation: Checks if a binding or an instance exists for the given ID.
     * @param string $id Identifier of the entry to look for.
     * @return bool
     */
    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || isset($this->instances[$id]);
    }

    /**
     * Get the concrete binding for a given abstract.
     * Purpose: Retrieves the concrete implementation or factory closure associated with an abstract type.
     * Problem it solves: Centralizes the logic for finding the correct resolver for a given dependency.
     * Internal working explanation: If a binding exists, it returns its concrete part; otherwise, it assumes the abstract is a class name.
     * @param string $abstract The abstract type or identifier.
     * @return mixed
     * @throws NotFoundExceptionInterface If no binding is found and the abstract is not a class.
     */
    protected function getConcrete(string $abstract): mixed
    {
        if (!isset($this->bindings[$abstract])) {
            return $abstract;
        }

        return $this->bindings[$abstract]['concrete'];
    }

    /**
     * Build an instance of the given concrete type.
     * Purpose: Instantiates a class, resolving its dependencies recursively.
     * Problem it solves: Automates object creation and dependency resolution, adhering to the principle of "Inversion of Control".
     * Internal working explanation: Uses PHP Reflection API to inspect the constructor of the concrete class, resolves its parameters, and then instantiates the class.
     * @param mixed $concrete The concrete class name or a closure.
     * @return mixed
     * @throws ContainerExceptionInterface If the concrete type cannot be built.
     */
    protected function build(mixed $concrete): mixed
    {
        if ($concrete instanceof \Closure) {
            return $concrete($this);
        }

        if (!class_exists($concrete)) {
            throw new \Core\Exceptions\NotFoundException(sprintf('Target class [%s] does not exist.', $concrete));
        }

        $reflector = new \ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            throw new \Core\Exceptions\ContainerException(sprintf('Target class [%s] is not instantiable.', $concrete));
        }

        $constructor = $reflector->getConstructor();

        if (is_null($constructor)) {
            return new $concrete;
        }

        $dependencies = $constructor->getParameters();

        $instances = $this->resolveDependencies($dependencies);

        return $reflector->newInstanceArgs($instances);
    }

    /**
     * Resolve all of the given dependencies recursively.
     * Purpose: Resolves the dependencies for a class constructor.
     * Problem it solves: Automatically provides the necessary arguments for a class to be instantiated.
     * Internal working explanation: Iterates through constructor parameters, determines their types, and resolves them from the container or by building new instances.
     * @param array<\ReflectionParameter> $dependencies The dependencies to resolve.
     * @return array<mixed>
     * @throws ContainerExceptionInterface If a dependency cannot be resolved.
     */
    protected function resolveDependencies(array $dependencies): array
    {
        $results = [];

        foreach ($dependencies as $dependency) {
            $type = $dependency->getType();

            if (is_null($type)) {
                if ($dependency->isDefaultValueAvailable()) {
                    $results[] = $dependency->getDefaultValue();
                } else {
                    throw new \Core\Exceptions\ContainerException(sprintf('Unresolvable dependency resolving [%s] in class %s', $dependency->getName(), $dependency->getDeclaringClass()->getName()));
                }
            } elseif ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $results[] = $this->get($type->getName());
            } else {
                // Handle scalar types or built-in types if default value is not available
                if ($dependency->isDefaultValueAvailable()) {
                    $results[] = $dependency->getDefaultValue();
                } else {
                    throw new \Core\Exceptions\ContainerException(sprintf('Unresolvable dependency resolving [%s] in class %s', $dependency->getName(), $dependency->getDeclaringClass()->getName()));
                }
            }
        }

        return $results;
    }
}
