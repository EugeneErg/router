<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Override;
use Psr\Http\Message\ServerRequestInterface;

/** The address is open to all, and that is said aloud. */
final readonly class ForEveryone implements Access
{
    #[Override]
    public function decide(ServerRequestInterface $request): Decision
    {
        return Decision::Allowed;
    }
}
