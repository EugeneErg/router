<?php

declare(strict_types=1);

namespace EugeneErg\Router;

use LogicException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * An {@see Access} answers by it, when the address is open and it is known who asks. The handler gets him by it too, and
 * does not find him out again.
 */
final readonly class Caller
{
    /** @param object $who a session, a user, a partner: what your handlers need */
    public function __construct(public object $who) {}

    /**
     * Who asks. The access of the address must have told it.
     *
     * @template T of object
     *
     * @param class-string<T> $class what your access gives
     *
     * @return T
     *
     * @throws LogicException when the address is open to those who are not known, or its access gives another class
     */
    public static function of(ServerRequestInterface $request, string $class): object
    {
        return self::find($request, $class) ?? throw new LogicException("The access of the address has not told who asks: {$class} is expected.");
    }

    /**
     * The same, for an address that is open to a guest too: null is a guest.
     *
     * @template T of object
     *
     * @param class-string<T> $class what your access gives
     *
     * @return null|T
     *
     * @throws LogicException when its access gives another class
     */
    public static function find(ServerRequestInterface $request, string $class): ?object
    {
        $who = $request->getAttribute(self::class);

        return match (true) {
            !$who instanceof self => null,
            $who->who instanceof $class => $who->who,
            default => throw new LogicException('The access of the address tells who asks by ' . $who->who::class . ", and not by {$class}."),
        };
    }
}
