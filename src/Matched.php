<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use LogicException;
use Psr\Http\Message\ServerRequestInterface;

/** The route a request has come to, with the values of its parameters. */
final readonly class Matched
{
    /** @param array<string, string> $parameters decoded, by their names */
    public function __construct(public Route $route, public array $parameters) {}

    /** What the router has put into the request: for a handler and for an access. */
    public static function of(ServerRequestInterface $request): self
    {
        $matched = $request->getAttribute(self::class);

        return $matched instanceof self ? $matched : throw new LogicException('The request has not come through the router.');
    }
}
