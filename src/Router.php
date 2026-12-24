<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Gives a request to the handler of its route. The access is asked first: a handler is not even made for one who may not. */
final readonly class Router implements RequestHandlerInterface
{
    public function __construct(private Routes $routes, private ContainerInterface $services, private Refusals $refusals) {}

    /** @throws ContainerExceptionInterface when the handler or the access cannot be made */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $matched = $this->routes->match($request->getMethod(), $request->getUri()->getPath());

        if ($matched instanceof NotMatched) {
            return $matched->methods === [] ? $this->refusals->notFound($request) : $this->refusals->methodNotAllowed($request, $matched->methods);
        }

        $request = $request->withAttribute(Matched::class, $matched);
        $access = $matched->route->access;

        $decision = ($access instanceof Access ? $access : $this->service($access, Access::class))->decide($request);

        if ($decision instanceof Caller) {
            $request = $request->withAttribute(Caller::class, $decision);
            $decision = Decision::Allowed;
        }

        return match ($decision) {
            Decision::Allowed => $this->service($matched->route->handler, RequestHandlerInterface::class)->handle($request),
            Decision::Unauthenticated => $this->refusals->unauthenticated($request),
            Decision::Forbidden => $this->refusals->forbidden($request),
        };
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     *
     * @throws ContainerExceptionInterface
     */
    private function service(string $class, string $type): object
    {
        $service = $this->services->get($class);

        return $service instanceof $type ? $service : throw new LogicException("{$class} is no {$type}.");
    }
}
