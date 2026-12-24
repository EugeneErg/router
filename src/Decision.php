<?php

declare(strict_types=1);

namespace EugeneErg\Router;

/** What an {@see Access} says of a request. */
enum Decision
{
    /** And nobody needs to know who asks; else answer by a {@see Caller}. */
    case Allowed;

    /** It is not known who asks: 401. */
    case Unauthenticated;

    /** It is known, and he may not: 403. */
    case Forbidden;
}
