<?php

declare(strict_types=1);

namespace EugeneErg\Router;

/**
 * Addresses for the same people, in a file of their own: for guests, for users, for administrators. Who these people
 * are and how they are known, is said where the group is taken: {@see Group::of()}.
 */
interface RouteGroup
{
    public function define(Group $routes): void;
}
