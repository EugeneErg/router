<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** The status alone, with no body. */
final readonly class BareRefusals implements Refusals
{
    public function __construct(private ResponseFactoryInterface $responses) {}

    #[Override]
    public function notFound(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->createResponse(404);
    }

    #[Override]
    public function methodNotAllowed(ServerRequestInterface $request, array $methods): ResponseInterface
    {
        return $this->responses->createResponse(405)->withHeader('Allow', implode(', ', $methods));
    }

    #[Override]
    public function unauthenticated(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->createResponse(401);
    }

    #[Override]
    public function forbidden(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->createResponse(403);
    }
}
