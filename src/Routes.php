<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use InvalidArgumentException;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The routes of an application. Their order does not matter: a segment that is written wins over a parameter, from the
 * left to the right, so "/orders/new" is never taken for "/orders/{id}".
 */
final readonly class Routes
{
    /** @var list<Route> */
    public array $all;

    private Node $root;

    /** @throws InvalidArgumentException when two routes are for the same requests */
    public function __construct(Route ...$routes)
    {
        $this->all = array_values($routes);
        $this->root = new Node();

        foreach ($routes as $route) {
            $node = $this->root;

            foreach ($route->segments as $segment) {
                $node = $node->grow($segment);
            }

            $same = $node->routes[$route->method] ?? null;

            if ($same !== null) {
                throw new InvalidArgumentException("{$route->method} {$route->path} of {$route->handler} and {$same->path} of {$same->handler} are for the same requests.");
            }

            $node->routes[$route->method] = $route;
        }
    }

    /** @param string $path as it is in the address, still encoded */
    public function match(string $method, string $path): Matched|NotMatched
    {
        $segments = array_map(rawurldecode(...), explode('/', substr($path, 1)));
        $methods = [];

        foreach ($this->root->find($segments) as [$node, $values]) {
            $route = $node->routes[$method] ?? ($method === 'HEAD' ? $node->routes['GET'] ?? null : null);

            if ($route !== null) {
                return new Matched($route, array_combine($route->names, $values));
            }

            $methods = [...$methods, ...array_keys($node->routes)];
        }

        return new NotMatched(array_values(array_unique([...$methods, ...\in_array('GET', $methods, true) ? ['HEAD'] : []])));
    }

    /**
     * What is wrong with the classes of the routes. They are not loaded before their addresses are opened, so ask it in tests.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->all as $route) {
            if (!is_a($route->handler, RequestHandlerInterface::class, true)) {
                $problems[] = "{$route->method} {$route->path}: {$route->handler} is no " . RequestHandlerInterface::class . '.';
            }

            if (\is_string($route->access) && !is_a($route->access, Access::class, true)) {
                $problems[] = "{$route->method} {$route->path}: {$route->access} is no " . Access::class . '.';
            }
        }

        return $problems;
    }
}
