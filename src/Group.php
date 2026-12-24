<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use InvalidArgumentException;
use Psr\Http\Server\RequestHandlerInterface;

/** The addresses of a {@see RouteGroup}: all of them have one access. */
final class Group
{
    /** @var list<Route> */
    private array $routes = [];

    /** @param Access|class-string<Access> $access */
    private function __construct(private readonly Access|string $access) {}

    /**
     * @param Access|class-string<Access> $access who may open the addresses, all of them
     *
     * @return list<Route>
     *
     * @throws InvalidArgumentException
     */
    public static function of(Access|string $access, RouteGroup $group): array
    {
        $routes = new self($access);
        $group->define($routes);

        return $routes->routes;
    }

    /**
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function get(string $path, string $handler): void
    {
        $this->route('GET', $path, $handler);
    }

    /**
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function post(string $path, string $handler): void
    {
        $this->route('POST', $path, $handler);
    }

    /**
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function put(string $path, string $handler): void
    {
        $this->route('PUT', $path, $handler);
    }

    /**
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function patch(string $path, string $handler): void
    {
        $this->route('PATCH', $path, $handler);
    }

    /**
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function delete(string $path, string $handler): void
    {
        $this->route('DELETE', $path, $handler);
    }

    /**
     * Any other method.
     *
     * @param class-string<RequestHandlerInterface> $handler
     *
     * @throws InvalidArgumentException
     */
    public function route(string $method, string $path, string $handler): void
    {
        $this->routes[] = new Route($method, $path, $handler, $this->access);
    }
}
