<?php

namespace Core;

/**
 * Class RouteCache
 * Purpose: A placeholder for a route caching mechanism to improve performance.
 * Problem it solves: In a production environment, parsing route definition files and building the route collection on every request can be inefficient. Caching the compiled routes to a single file avoids this overhead.
 * Internal working explanation: This class would be responsible for generating a cache file from the registered routes and for loading routes from the cache if it exists and is up-to-date.
 */
class RouteCache
{
    /**
     * The path to the route cache file.
     * @var string
     */
    protected string $cachePath;

    public function __construct(string $cachePath)
    {
        $this->cachePath = $cachePath;
    }

    /**
     * Check if a route cache file exists.
     * @return bool
     */
    public function exists(): bool
    {
        return file_exists($this->cachePath);
    }

    /**
     * Load routes from the cache file.
     * @return array<Route>
     */
    public function load(): array
    {
        if ($this->exists()) {
            return require $this->cachePath;
        }
        return [];
    }

    /**
     * Write the given routes to the cache file.
     * @param array<Route> $routes
     * @return void
     */
    public function cache(array $routes): void
    {
        $code = "<?php\n\nreturn " . var_export($routes, true) . ";\n";
        file_put_contents($this->cachePath, $code);
    }
}
