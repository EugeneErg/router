<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Psr\Http\Message\ServerRequestInterface;

/** Who may open an address. A route cannot be made without it. */
interface Access
{
    public function decide(ServerRequestInterface $request): Decision;
}
