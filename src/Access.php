<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Psr\Http\Message\ServerRequestInterface;

/** Who may open an address. A route cannot be made without it. */
interface Access
{
    /** @return Caller|Decision {@see Caller} opens the address as {@see Decision::Allowed} does, and tells the handler who asks */
    public function decide(ServerRequestInterface $request): Caller|Decision;
}
