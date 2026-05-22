<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Http;

use Mezzio\Application;

class RouteGroup
{
    private string $prefix = '';
    private array $middleware = [];
    private ?string $groupName = null;

    public function __construct(public readonly Application $app) {}

    // Set prefix for the group
    public function prefix(string $prefix): self
    {
        return clone($this, withProperties: [
            'prefix' => $this->prefix . $prefix,
        ]);
    }

    // Set base name for the group
    public function name(string $name): self
    {
        return clone($this, withProperties: [
            'groupName' => $this->groupName . $name,
        ]);
    }

    // Attach middleware to the group
    public function middleware(array $middleware): self
    {
        return clone($this, withProperties: [
            'middleware' => array_merge($this->middleware, $middleware),
        ]);
    }

    // Nested group
    public function group(callable $callback): self
    {
        $group = clone($this);
        $callback($group);

        return $this;
    }

    // Register GET route
    public function get(string $path, $handler, ?string $name = null): self
    {
        $this->addRoute('get', $path, $handler, $name);
        return $this;
    }

    // Register POST route
    public function post(string $path, $handler, ?string $name = null): self
    {
        $this->addRoute('post', $path, $handler, $name);
        return $this;
    }

    // Register PUT route
    public function put(string $path, $handler, ?string $name = null): self
    {
        $this->addRoute('put', $path, $handler, $name);
        return $this;
    }

    // Register DELETE route
    public function delete(string $path, $handler, ?string $name = null): self
    {
        $this->addRoute('delete', $path, $handler, $name);
        return $this;
    }

    // Internal: add route
    private function addRoute(string $method, string $path, $handler, ?string $name = null): void
    {
        $fullHandler = empty($this->middleware) ? $handler : array_merge($this->middleware, [$handler]);

        // Combine group name and route name
        if ($this->groupName) {
            $name = $this->groupName . $name;
        }

        $this->app->{$method}($this->prefix . $path, $fullHandler, $name);
    }
}
