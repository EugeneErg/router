<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use Override;
use Psr\Http\Message\ServerRequestInterface;
use SensitiveParameter;

/**
 * An address for another server of yours, which tells in a header a secret both of them know.
 *
 * Without a secret it is closed to all: a setting forgotten must not open it.
 */
final readonly class SharedSecret implements Access
{
    public function __construct(private string $header, #[SensitiveParameter] private ?string $secret) {}

    #[Override]
    public function decide(ServerRequestInterface $request): Decision
    {
        // compared in a time that does not tell how much of it is right
        return ($this->secret ?? '') !== '' && hash_equals($this->secret, $request->getHeaderLine($this->header))
            ? Decision::Allowed
            : Decision::Forbidden;
    }
}
