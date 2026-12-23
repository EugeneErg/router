<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** What is answered when no handler is asked. */
interface Refusals
{
    public function notFound(ServerRequestInterface $request): ResponseInterface;

    /** @param list<string> $methods those the address may be opened by */
    public function methodNotAllowed(ServerRequestInterface $request, array $methods): ResponseInterface;

    public function unauthenticated(ServerRequestInterface $request): ResponseInterface;

    public function forbidden(ServerRequestInterface $request): ResponseInterface;
}
